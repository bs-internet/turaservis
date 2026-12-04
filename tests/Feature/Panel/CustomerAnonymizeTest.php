<?php

declare(strict_types=1);

use App\Enums\UserStatus;
use App\Events\Panel\Members\MemberAnonymizedEvent;
use App\Models\Account;
use App\Models\Equipment;
use App\Models\Media;
use App\Models\ServiceRecord;
use App\Models\User;
use App\Services\Account\AccountProvisioner;
use App\Services\Panel\Members\CustomerAnonymizer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

/*
 * KVKK silme talebi: kişisel veriler silinir, servis / tahsilat kayıtları
 * "Anonim müşteri" adıyla kalır.
 */

beforeEach(function () {
    Notification::fake();
    Storage::fake('private');
    $this->admin = User::factory()->admin()->create();
});

/**
 * @return array{0: User, 1: Account, 2: ServiceRecord}
 */
function kvkkCustomer(User $admin): array
{
    $member = User::factory()->member()->create(['name' => 'Ayşe Yılmaz', 'email' => 'ayse@example.com', 'phone' => '0532 111 22 33']);
    /** @var Account $account */
    $account = app(AccountProvisioner::class)->ensureForUser($member);
    $account->update(['title' => 'Ayşe Yılmaz', 'tax_number' => '12345678901', 'notes' => 'Kapıcıya bırakılabilir']);
    $account->address()->create(['address' => 'Moda Cad. 1']);
    $equipment = Equipment::factory()->create(['account_id' => $account->id]);

    test()->actingAs($admin)->post(route('panel.service.store'), ['equipment_id' => $equipment->id, 'complaint' => 'Arıza'])->assertSessionHasNoErrors();
    $record = ServiceRecord::query()->latest('received_at')->firstOrFail();

    test()->post(route('panel.service.start', $record));
    test()->post(route('panel.service.photos.store', $record), ['photos' => [UploadedFile::fake()->image('on.jpg')]]);
    test()->post(route('panel.service.items.store', $record), ['type' => 'labor', 'description' => 'İşçilik', 'quantity' => '1', 'unit_price' => '100', 'tax_rate' => '20']);
    // Tahsilat teslime hazırda girilir.
    test()->patch(route('panel.service.status', $record), ['status' => 'ready']);
    test()->post(route('panel.service.payments.store', $record), ['amount' => '120', 'method' => 'cash'])->assertSessionHas('toast.type', 'success');

    return [$member, $account, $record];
}

test('anonymizing removes personal data but keeps service and payment records', function () {
    [$member, $account, $record] = kvkkCustomer($this->admin);

    $this->patch(route('panel.service.status', $record), ['status' => 'ready']);
    $this->post(route('panel.service.deliver', $record), ['recipient_name' => 'Mehmet Yılmaz', 'recipient_phone' => '0533 000 11 22', 'recipient_relation' => 'Eşi']);

    $photo = $record->media()->firstOrFail();

    Event::fakeExcept([MemberAnonymizedEvent::class]);

    $this->post(route('panel.members.anonymize', $member))->assertSessionHas('toast.type', 'success');

    $account->refresh();
    $member->refresh();
    $record->refresh();

    expect($account->title)->toBe(CustomerAnonymizer::NAME)
        ->and($account->tax_number)->toBeNull()
        ->and($account->notes)->toBeNull()
        ->and($account->isAnonymized())->toBeTrue()
        ->and($account->address()->exists())->toBeFalse()
        ->and($member->name)->toBe(CustomerAnonymizer::NAME)
        ->and($member->email)->toEndWith('@anonim.invalid')
        ->and($member->phone)->toBeNull()
        ->and($member->app_access_at)->toBeNull()
        ->and($member->status)->toBe(UserStatus::Passive)
        ->and($record->delivery->recipient_name)->toBe(CustomerAnonymizer::NAME)
        ->and($record->delivery->recipient_phone)->toBeNull()
        ->and(Media::query()->whereKey($photo->id)->exists())->toBeFalse()
        // Mali kayıtlar kalır.
        ->and($record->paid_total)->toBe(12000)
        ->and($record->items()->count())->toBe(1);

    Storage::disk('private')->assertMissing($photo->path);
});

test('modules are told to purge their data', function () {
    [$member, $account, $record] = kvkkCustomer($this->admin);
    $this->post(route('panel.service.deliver', $record), ['recipient_name' => 'Ayşe Yılmaz']);

    Event::fake([MemberAnonymizedEvent::class]);

    $this->post(route('panel.members.anonymize', $member));

    Event::assertDispatched(MemberAnonymizedEvent::class, fn ($event) => $event->account->is($account));
});

test('a customer with an open service record cannot be anonymized', function () {
    [$member, $account] = kvkkCustomer($this->admin);

    $this->post(route('panel.members.anonymize', $member))->assertSessionHas('toast.type', 'warning');

    expect($account->refresh()->isAnonymized())->toBeFalse();
});

test('an anonymized customer card cannot be edited or given access', function () {
    [$member, , $record] = kvkkCustomer($this->admin);
    $this->post(route('panel.service.deliver', $record), ['recipient_name' => 'Ayşe Yılmaz']);
    $this->post(route('panel.members.anonymize', $member));

    $this->get(route('panel.members.edit', $member))->assertRedirect(route('panel.members.show', $member));
    $this->put(route('panel.members.update', $member), ['type' => 'individual', 'name' => 'Geri Geldi'])->assertSessionHas('toast.type', 'warning');
    $this->post(route('panel.members.access.grant', $member))->assertSessionHas('toast.type', 'warning');
    $this->post(route('panel.members.anonymize', $member))->assertSessionHas('toast.type', 'warning');

    expect($member->refresh()->name)->toBe(CustomerAnonymizer::NAME);
});
