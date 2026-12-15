<?php

declare(strict_types=1);

use App\Mail\Panel\Service\ServiceCustomerMail;
use App\Models\Account;
use App\Models\Carrier;
use App\Models\Equipment;
use App\Models\ServiceRecord;
use App\Models\User;
use App\Notifications\Panel\Service\ServiceCustomerNotification;
use App\Services\Account\AccountProvisioner;
use App\Support\Service\ServiceDocument;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

/*
 * Kargo: Tanımlamalar → Kargo Firmaları, kabulde "Kargoyla geldi" ve teslimde
 * "Kargoyla gönder" (takip bağlantısı müşteriye gider).
 */

beforeEach(function () {
    Notification::fake();
    $this->admin = User::factory()->admin()->create();
    $this->carrier = Carrier::query()->create([
        'name' => 'Test Kargo',
        'tracking_url' => 'https://kargo.example/takip?no={code}',
        'status' => 'active',
    ]);
});

function cargoCustomer(): array
{
    $member = User::query()->where('email', 'musteri@example.com')->first()
        ?? User::factory()->member()->create(['email' => 'musteri@example.com']);

    /** @var Account $account */
    $account = app(AccountProvisioner::class)->ensureForUser($member);
    $account->update(['title' => 'Kargo Müşterisi']);

    return [$account, $member];
}

function cargoReadyRecord(User $admin, array $intake = []): ServiceRecord
{
    [$account] = cargoCustomer();
    $equipment = Equipment::factory()->create(['account_id' => $account->id]);

    test()->actingAs($admin)
        ->post(route('panel.service.store'), ['equipment_id' => $equipment->id, 'complaint' => 'Arıza', ...$intake])
        ->assertSessionHasNoErrors();

    $record = ServiceRecord::query()->latest('received_at')->latest('number')->firstOrFail();
    test()->post(route('panel.service.start', $record));
    test()->patch(route('panel.service.status', $record), ['status' => 'ready'])->assertSessionHasNoErrors();

    return $record->refresh();
}

test('default carriers are installed by the migration', function () {
    expect(Carrier::query()->where('name', 'Yurtiçi Kargo')->value('tracking_url'))->toContain('{code}');
});

test('tracking link puts the encoded number into the template', function () {
    expect($this->carrier->trackingLink(' AB 12 '))->toBe('https://kargo.example/takip?no=AB%2012')
        ->and($this->carrier->trackingLink(null))->toBeNull()
        ->and(Carrier::link(null, '123'))->toBeNull();
});

test('carrier tracking url must be http(s)', function () {
    $this->actingAs($this->admin)
        ->post(route('panel.tools.definitions.carriers.store'), ['name' => 'X', 'tracking_url' => 'javascript:alert(1)'])
        ->assertSessionHasErrors('tracking_url');
});

test('intake marks a cargo arrival, freezes the carrier name and drops the dropoff person', function () {
    [$account] = cargoCustomer();
    $equipment = Equipment::factory()->create(['account_id' => $account->id]);

    $this->actingAs($this->admin)->post(route('panel.service.store'), [
        'equipment_id' => $equipment->id,
        'complaint' => 'Arıza',
        'arrived_by_cargo' => '1',
        'arrival_carrier_id' => $this->carrier->id,
        'arrival_tracking_number' => 'GEL-1',
        'dropoff_name' => 'Kurye',
    ])->assertSessionHasNoErrors();

    $record = ServiceRecord::query()->sole();
    $this->carrier->update(['name' => 'Yeni Ad']);

    expect($record->arrived_by_cargo)->toBeTrue()
        ->and($record->arrival_carrier_name)->toBe('Test Kargo')
        ->and($record->arrival_tracking_number)->toBe('GEL-1')
        ->and($record->dropoff_name)->toBeNull()
        ->and(ServiceDocument::make($record->refresh(), ServiceDocument::INTAKE)['arrival'])
        ->toBe(['carrier' => 'Test Kargo', 'tracking_number' => 'GEL-1']);
});

test('a passive carrier cannot be picked', function () {
    $this->carrier->update(['status' => 'passive']);
    [$account] = cargoCustomer();
    $equipment = Equipment::factory()->create(['account_id' => $account->id]);

    $this->actingAs($this->admin)->post(route('panel.service.store'), [
        'equipment_id' => $equipment->id,
        'complaint' => 'Arıza',
        'arrived_by_cargo' => '1',
        'arrival_carrier_id' => $this->carrier->id,
    ])->assertSessionHasErrors('arrival_carrier_id');
});

test('delivery by cargo needs a carrier and a tracking number', function () {
    $record = cargoReadyRecord($this->admin);

    $this->post(route('panel.service.deliver', $record), ['method' => 'cargo'])
        ->assertSessionHasErrors(['carrier_id', 'tracking_number']);

    expect($record->refresh()->delivered_at)->toBeNull();
});

test('delivery by cargo closes the record and sends the tracking link to the customer', function () {
    $record = cargoReadyRecord($this->admin);

    $this->post(route('panel.service.deliver', $record), [
        'method' => 'cargo',
        'carrier_id' => $this->carrier->id,
        'tracking_number' => 'TR123',
    ])->assertSessionHasNoErrors();

    $record->refresh()->load('status', 'delivery', 'customer.member');
    $member = $record->customer->member;

    expect($record->status->code)->toBe('delivered')
        ->and($record->delivery->method)->toBe('cargo')
        ->and($record->delivery->carrier_name)->toBe('Test Kargo')
        ->and($record->delivery->tracking_number)->toBe('TR123')
        // Alıcı boş bırakıldı: müşterinin adı.
        ->and($record->delivery->recipient_name)->toBe('Kargo Müşterisi')
        ->and($record->delivery->trackingLink())->toBe('https://kargo.example/takip?no=TR123');

    Notification::assertSentTo($member, ServiceCustomerNotification::class, fn (ServiceCustomerNotification $notification): bool => $notification->kind === ServiceCustomerNotification::DELIVERED
        && $notification->toArray($member)['title'] === "{$record->number}: cihazınız kargoya verildi");

    $html = (new ServiceCustomerMail($member, $record, ServiceCustomerNotification::DELIVERED))->render();
    expect($html)->toContain('https://kargo.example/takip?no=TR123')
        ->and($html)->toContain('Kargoyu takip et');

    $tracking = ServiceDocument::make($record, ServiceDocument::TRACKING);
    expect($tracking['delivery']['cargo'])->toBe([
        'carrier' => 'Test Kargo',
        'tracking_number' => 'TR123',
        'tracking_url' => 'https://kargo.example/takip?no=TR123',
    ]);

    $this->get(route('panel.service.show', $record))
        ->assertInertia(fn (Assert $page) => $page
            ->where('record.data.delivery.cargo.tracking_number', 'TR123')
            ->where('record.data.delivery.cargo.tracking_url', 'https://kargo.example/takip?no=TR123')
            ->has('carriers'));
});

test('hand delivery keeps working without cargo fields', function () {
    $record = cargoReadyRecord($this->admin);

    $this->post(route('panel.service.deliver', $record), ['recipient_name' => 'Ayşe'])->assertSessionHasNoErrors();

    expect($record->refresh()->delivery->method)->toBe('hand')
        ->and($record->delivery->carrier_id)->toBeNull()
        ->and(ServiceDocument::make($record, ServiceDocument::DELIVERY)['delivery']['cargo'])->toBeNull();
});

test('a record delivered by cargo shows "Kargolandı" but stays under the delivered tab', function () {
    $shipped = cargoReadyRecord($this->admin);
    $this->post(route('panel.service.deliver', $shipped), [
        'method' => 'cargo',
        'carrier_id' => $this->carrier->id,
        'tracking_number' => 'TR9',
    ])->assertSessionHasNoErrors();

    $handed = cargoReadyRecord($this->admin);
    $this->post(route('panel.service.deliver', $handed), ['recipient_name' => 'Ayşe'])->assertSessionHasNoErrors();
    $this->get(route('panel.service.index', ['status' => 'delivered']))
        ->assertInertia(function (Assert $page) use ($shipped, $handed) {
            $rows = collect($page->toArray()['props']['records']['data'])->keyBy('id');

            expect($rows[$shipped->id]['status']['name'])->toBe(ServiceRecord::SHIPPED_LABEL)
                ->and($rows[$shipped->id]['status']['code'])->toBe('delivered')
                ->and($rows[$handed->id]['status']['name'])->toBe('Teslim edildi');
        });

    $this->get(route('panel.service.show', $shipped))
        ->assertInertia(fn (Assert $page) => $page->where('record.data.status.name', ServiceRecord::SHIPPED_LABEL));

    expect(ServiceDocument::make($shipped->refresh(), ServiceDocument::DELIVERY)['status']['name'])->toBe(ServiceRecord::SHIPPED_LABEL);
});

test('cargo delivery works over the api', function () {
    $record = cargoReadyRecord($this->admin);
    $token = $this->admin->createToken('t', ['read', 'write'])->plainTextToken;

    $this->withToken($token)
        ->postJson("/api/v1/service/{$record->id}/deliver", ['method' => 'cargo', 'carrier_id' => $this->carrier->id, 'tracking_number' => 'API-1'])
        ->assertOk();

    expect($record->refresh()->delivery->tracking_number)->toBe('API-1');

    $this->withToken($token)->getJson('/api/v1/tools/definitions/carriers')->assertOk()->assertJsonFragment(['name' => 'Test Kargo']);
});
