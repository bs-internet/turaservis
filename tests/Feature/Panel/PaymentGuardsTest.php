<?php

declare(strict_types=1);

use App\Models\Equipment;
use App\Models\ServiceRecord;
use App\Models\User;
use App\Services\Account\AccountProvisioner;
use App\Support\Money;
use Illuminate\Support\Facades\Notification;

/*
 * Tahsilat sınırları: fazla ödeme alınmaz, tahsilat servis toplamının
 * üstünde kalamaz, tahsilatı olan kayıt iptal edilmez. Devirden sonra yeni
 * sahip önceki sahibin servislerini görmez.
 */

beforeEach(function () {
    Notification::fake();
    $this->admin = User::factory()->admin()->create();

    $member = User::factory()->member()->create();
    $this->account = app(AccountProvisioner::class)->ensureForUser($member);
    $this->member = $member;

    $this->actingAs($this->admin)->post(route('panel.service.store'), [
        'equipment_id' => Equipment::factory()->create(['account_id' => $this->account->id])->id,
        'complaint' => 'Açılmıyor',
    ]);
    $this->record = ServiceRecord::query()->sole();

    $this->post(route('panel.service.start', $this->record));
    $this->post(route('panel.service.items.store', $this->record), [
        'type' => 'labor', 'description' => 'İşçilik', 'quantity' => '1', 'unit_price' => '100', 'tax_rate' => '0',
    ]);
    $this->patch(route('panel.service.status', $this->record), ['status' => 'ready']);
});

test('a payment cannot exceed the remaining balance', function () {
    $this->post(route('panel.service.payments.store', $this->record), ['amount' => '150', 'method' => 'cash'])
        ->assertSessionHas('toast.message', 'Tahsilat kalan borçtan (100,00 ₺) fazla olamaz.');

    $this->post(route('panel.service.payments.store', $this->record), ['amount' => '100', 'method' => 'cash'])
        ->assertSessionHas('toast.type', 'success');

    expect($this->record->refresh()->balance())->toBe(0);

    // Teslimde de borçtan fazlası girilemez.
    $this->post(route('panel.service.deliver', $this->record), ['recipient_name' => 'Ayşe', 'payment_amount' => '5', 'payment_method' => 'cash'])
        ->assertSessionHasErrors(['payment_amount' => 'Ödeme kalan borçtan (0,00 ₺) fazla olamaz.']);
})->skip(fn () => ! str_contains(Money::format(10000), '100,00'), 'para biçimi farklı');

test('a record with payments cannot be cancelled until the payment is removed', function () {
    $this->post(route('panel.service.payments.store', $this->record), ['amount' => '40', 'method' => 'cash']);

    $this->post(route('panel.service.cancel', $this->record), ['text' => 'Vazgeçti'])
        ->assertSessionHas('toast.message', 'Tahsilatı olan kayıt iptal edilemez; önce Ödemeler sekmesinden tahsilatı silin.');
    expect($this->record->refresh()->cancelled_at)->toBeNull();

    $payment = $this->record->payments()->sole();
    $this->delete(route('panel.service.payments.destroy', ['record' => $this->record, 'payment' => $payment]));
    $this->post(route('panel.service.cancel', $this->record), ['text' => 'Vazgeçti'])->assertSessionHas('toast.type', 'success');

    expect($this->record->refresh()->cancelled_at)->not->toBeNull();
});

test('items cannot drop the total below what was already collected', function () {
    $this->post(route('panel.service.payments.store', $this->record), ['amount' => '100', 'method' => 'cash']);
    $this->patch(route('panel.service.status', $this->record), ['status' => 'in_progress']);

    $item = $this->record->items()->sole();
    $this->delete(route('panel.service.items.destroy', ['record' => $this->record, 'item' => $item]))
        ->assertSessionHas('toast.type', 'warning');

    expect($this->record->items()->count())->toBe(1)
        ->and($this->record->refresh()->total)->toBe(10000);
});

test('after a transfer the new owner does not see the previous owner records of the device', function () {
    $this->post(route('panel.service.payments.store', $this->record), ['amount' => '100', 'method' => 'cash']);
    $this->post(route('panel.service.deliver', $this->record), ['recipient_name' => 'Ayşe']);

    $newMember = User::factory()->member()->create(['app_access_at' => now(), 'email_verified_at' => now()]);
    $newAccount = app(AccountProvisioner::class)->ensureForUser($newMember);

    $this->post(route('panel.service.store'), [
        'equipment_id' => $this->record->equipment_id, 'transfer' => 1, 'account_id' => $newAccount->id, 'complaint' => 'Yeni sahip',
    ])->assertSessionHasNoErrors();
    $own = ServiceRecord::query()->where('complaint', 'Yeni sahip')->sole();

    $this->actingAs($newMember)
        ->get(route('app.equipment.show', $this->record->equipment_id))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->has('services', 1)->where('services.0.id', $own->id));

    $this->get(route('app.equipment.index'))
        ->assertInertia(fn ($page) => $page->has('equipment.0.services', 1)->where('equipment.0.services.0.id', $own->id));
});

test('editing a device cannot change its owner; only the intake transfer does', function () {
    $other = app(AccountProvisioner::class)->ensureForUser(User::factory()->member()->create());
    $equipment = $this->record->equipment;

    $this->put(route('panel.equipment.update', $equipment), [
        'account_id' => $other->id, 'model' => 'X1', 'serial_no' => $equipment->serial_no,
    ])->assertSessionHasNoErrors();

    expect($equipment->refresh()->account_id)->toBe($this->account->id)
        ->and($equipment->model)->toBe('X1');
});
