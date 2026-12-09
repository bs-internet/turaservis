<?php

declare(strict_types=1);

use App\Enums\CustomerType;
use App\Models\Activity;
use App\Models\Equipment;
use App\Models\EquipmentBrand;
use App\Models\User;
use App\Services\Account\AccountProvisioner;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

/*
 * Her yazma iz bırakır: güncelleme satırı neyin değiştiğini taşır. Kişisel veri
 * taşımayan kayıtta eski → yeni değer, müşteride yalnız alan adları; hiçbir şey
 * değişmediyse satır yazılmaz.
 */

beforeEach(function () {
    Notification::fake();
    $this->admin = User::factory()->admin()->create();
});

test('an equipment update records what changed, with relation names', function () {
    $member = User::factory()->member()->create();
    $account = app(AccountProvisioner::class)->ensureForUser($member);
    $old = EquipmentBrand::query()->create(['name' => 'Eski Marka', 'status' => 'active']);
    $new = EquipmentBrand::query()->create(['name' => 'Yeni Marka', 'status' => 'active']);
    $equipment = Equipment::factory()->create(['account_id' => $account->id, 'equipment_brand_id' => $old->id, 'model' => 'A1']);

    $this->actingAs($this->admin)
        ->put(route('panel.equipment.update', $equipment), [
            'account_id' => $account->id,
            'equipment_brand_id' => $new->id,
            'equipment_category_id' => $equipment->equipment_category_id,
            'model' => 'A2',
            'serial_no' => $equipment->serial_no,
        ])
        ->assertSessionHasNoErrors();

    $log = Activity::query()->where('event', 'updated')->whereMorphedTo('subject', $equipment)->sole();

    expect($log->getProperty('changes'))->toMatchArray([
        'equipment_brand_id' => ['from' => 'Eski Marka', 'to' => 'Yeni Marka'],
        'model' => ['from' => 'A1', 'to' => 'A2'],
    ]);

    $this->get(route('panel.tools.activity'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('activities.data.0.changes.0.label', 'Marka')
        );
});

test('a customer update records only the changed field names, and no change writes nothing', function () {
    $this->actingAs($this->admin)->post(route('panel.members.store'), [
        'type' => CustomerType::Individual->value,
        'name' => 'İz Müşterisi',
        'phone' => '0532 111 22 33',
    ]);
    $customer = User::query()->where('name', 'İz Müşterisi')->firstOrFail();

    $payload = ['type' => CustomerType::Individual->value, 'name' => 'İz Müşterisi', 'phone' => '0532 999 88 77'];
    $this->put(route('panel.members.update', $customer), $payload)->assertSessionHasNoErrors();
    $this->put(route('panel.members.update', $customer), $payload)->assertSessionHasNoErrors();

    $logs = Activity::query()->where('event', 'updated')->whereMorphedTo('subject', $customer)->get();

    expect($logs)->toHaveCount(1)
        ->and($logs[0]->getProperty('fields'))->toBe(['phone'])
        // Kişisel veri: değer günlüğe yazılmaz.
        ->and(json_encode($logs[0]->properties))->not->toContain('999');
});

test('the services menu item carries the open service count as a badge', function () {
    $member = User::factory()->member()->create();
    $account = app(AccountProvisioner::class)->ensureForUser($member);
    $equipment = Equipment::factory()->create(['account_id' => $account->id]);

    $badge = fn () => collect($this->actingAs($this->admin)->get(route('panel.dashboard'))->inertiaProps('navigation'))
        ->flatMap(fn (array $group) => $group['items'])
        ->firstWhere('key', 'panel.service.index')['count'];

    // Sıfır rozet çizilmez.
    expect($badge())->toBeNull();

    $this->post(route('panel.service.store'), ['equipment_id' => $equipment->id, 'complaint' => 'x'])->assertSessionHasNoErrors();

    expect($badge())->toBe(1);
});
