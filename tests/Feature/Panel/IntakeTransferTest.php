<?php

declare(strict_types=1);

use App\Models\Account;
use App\Models\Equipment;
use App\Models\FaultDefinition;
use App\Models\ServiceRecord;
use App\Models\User;
use App\Services\Account\AccountProvisioner;
use App\Support\Service\Faults;
use App\Support\Service\ServiceDocument;
use Illuminate\Support\Facades\Notification;

/*
 * Kabul: cihaz el değiştirdiyse devir, cihazı getiren kişi ve kabuldeki
 * hasarlar (Servis Tanımları → Tanımlı Hasarlar).
 */

beforeEach(function () {
    Notification::fake();
    $this->admin = User::factory()->admin()->create();
});

function transferAccount(string $name = 'Eski Sahip'): Account
{
    $account = app(AccountProvisioner::class)->ensureForUser(User::factory()->member()->create(['name' => $name]));
    $account->update(['title' => $name]);

    return $account;
}

test('a registered device moves to its new owner at intake; old records stay with the old owner', function () {
    $old = transferAccount();
    $equipment = Equipment::factory()->create(['account_id' => $old->id]);

    // Eski kayıt (kapalı) eski sahipte kalır.
    $this->actingAs($this->admin)->post(route('panel.service.store'), ['equipment_id' => $equipment->id, 'complaint' => 'İlk']);
    $first = ServiceRecord::query()->sole();
    $this->post(route('panel.service.cancel', $first), ['text' => 'Vazgeçti']);

    // Devir seçilmeden başka müşteri verilemez.
    $new = transferAccount('Yeni Sahip');
    $this->post(route('panel.service.store'), ['equipment_id' => $equipment->id, 'account_id' => $new->id, 'complaint' => 'x'])
        ->assertSessionHasErrors('account_id');

    $this->post(route('panel.service.store'), ['equipment_id' => $equipment->id, 'transfer' => 1, 'account_id' => $new->id, 'complaint' => 'İkinci'])
        ->assertSessionHasNoErrors();

    $second = ServiceRecord::query()->where('complaint', 'İkinci')->sole();

    expect($equipment->refresh()->account_id)->toBe($new->id)
        ->and($second->account_id)->toBe($new->id)
        ->and($first->refresh()->account_id)->toBe($old->id);

    $this->assertDatabaseHas('activity_log', ['event' => 'transferred', 'subject_id' => $equipment->id]);
});

test('a transfer can open a new customer at intake', function () {
    $equipment = Equipment::factory()->create(['account_id' => transferAccount()->id]);

    $this->actingAs($this->admin)
        ->post(route('panel.service.store'), [
            'equipment_id' => $equipment->id,
            'transfer' => 1,
            'customer' => ['type' => 'individual', 'name' => 'İkinci El Alıcı', 'phone' => '0533 444 55 66'],
            'complaint' => 'x',
        ])
        ->assertSessionHasNoErrors();

    expect($equipment->refresh()->customer->title)->toBe('İkinci El Alıcı');
});

test('the person who brought the device and the intake damages are printed on the receipt', function () {
    FaultDefinition::query()->create(['kind' => 'damage', 'name' => 'Ekran çizik', 'status' => 'active']);
    FaultDefinition::query()->create(['kind' => 'fault', 'name' => 'Açılmıyor', 'status' => 'active']);

    expect(collect(Faults::options('damage'))->pluck('name')->all())->toBe(['Ekran çizik'])
        ->and(collect(Faults::options())->pluck('name')->all())->toBe(['Açılmıyor']);

    $equipment = Equipment::factory()->create(['account_id' => transferAccount()->id]);

    $this->actingAs($this->admin)
        ->post(route('panel.service.store'), [
            'equipment_id' => $equipment->id,
            'faults' => ['Açılmıyor'],
            'damages' => ['Ekran çizik'],
            'dropoff_name' => 'Mehmet Kurye',
            'dropoff_phone' => '0532 111 22 33',
            'dropoff_relation' => 'Kurye',
        ])
        ->assertSessionHasNoErrors();

    $record = ServiceRecord::query()->sole();

    expect($record->damages)->toBe(['Ekran çizik'])
        ->and($record->dropoff_phone)->toBe('+905321112233');

    $this->get(route('panel.service.receipt', ['record' => $record, 'type' => 'intake']))
        ->assertOk()
        ->assertSee('Kabuldeki hasar')
        ->assertSee('Ekran çizik')
        ->assertSee('Mehmet Kurye');

    // Takip sayfası getireni göstermez.
    expect(ServiceDocument::make($record, ServiceDocument::TRACKING)['dropoff'])->toBeNull();
});

test('damage definitions are managed on their own page', function () {
    $this->actingAs($this->admin)
        ->post(route('panel.settings.service.damages.store'), ['name' => 'Kasa ezik', 'status' => 'active'])
        ->assertSessionHasNoErrors();

    $damage = FaultDefinition::query()->sole();

    expect($damage->kind)->toBe('damage');

    // Arıza rotasından hasar düzenlenmez.
    $this->put(route('panel.settings.service.faults.update', $damage), ['name' => 'x', 'status' => 'active'])->assertNotFound();
});
