<?php

declare(strict_types=1);

use App\Enums\Status;
use App\Models\Accessory;
use App\Models\Equipment;
use App\Models\ServiceRecord;
use App\Models\User;
use App\Services\Account\AccountProvisioner;
use App\Support\Service\Accessories;
use Inertia\Testing\AssertableInertia as Assert;

/*
 * Cihazlar → Aksesuarlar: servis kaydında önerilen aksesuar adları.
 */

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    // Kurulumun sık kullanılanları olmadan, temiz liste.
    Accessory::query()->forceDelete();
});

function accessoryEquipment(): Equipment
{
    $member = User::factory()->member()->create();
    $account = app(AccountProvisioner::class)->ensureForUser($member);

    return Equipment::factory()->create(['account_id' => $account->id]);
}

test('accessories are listed, added, renamed and deleted', function () {
    $this->actingAs($this->admin)
        ->post(route('panel.equipment.accessories.store'), ['name' => '  Şarj   aleti ', 'status' => 'active', 'sort_order' => 1])
        ->assertSessionHas('toast.type', 'success');

    $accessory = Accessory::query()->sole();
    expect($accessory->name)->toBe('Şarj aleti');

    $this->withoutVite()->get(route('panel.equipment.accessories.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('panel/equipment/accessories')
            ->where('accessories.0.name', 'Şarj aleti'));

    $this->put(route('panel.equipment.accessories.update', $accessory), ['name' => 'Şarj cihazı', 'status' => 'passive'])
        ->assertSessionHas('toast.type', 'success');
    expect($accessory->refresh())->name->toBe('Şarj cihazı')->status->toBe(Status::Passive);

    // Aynı ad ikinci kez eklenmez.
    $this->post(route('panel.equipment.accessories.store'), ['name' => 'Şarj cihazı', 'status' => 'active'])
        ->assertSessionHasErrors('name');

    $this->delete(route('panel.equipment.accessories.destroy', $accessory))
        ->assertSessionHas('toast.type', 'success');
    expect(Accessory::query()->count())->toBe(0);
});

test('only active accessories are suggested on the record form', function () {
    Accessory::query()->create(['name' => 'Kablo', 'status' => Status::Active]);
    Accessory::query()->create(['name' => 'Kutu', 'status' => Status::Passive]);

    expect(Accessories::suggestions())->toBe(['Kablo']);
});

test('a new accessory written on a record joins the list; a removed one is not brought back', function () {
    Accessory::query()->create(['name' => 'Kutu', 'status' => Status::Passive]);
    $deleted = Accessory::query()->create(['name' => 'Çanta', 'status' => Status::Active]);
    $deleted->delete();

    $equipment = accessoryEquipment();

    $this->actingAs($this->admin)->post(route('panel.service.store'), [
        'equipment_id' => $equipment->id,
        'complaint' => 'Açılmıyor',
        'accessories' => ['Saat kordonu', 'kutu', 'ÇANTA'],
    ])->assertRedirect(route('panel.service.index'));

    expect(ServiceRecord::query()->sole()->accessories)->toBe(['Saat kordonu', 'kutu', 'ÇANTA'])
        ->and(Accessory::query()->pluck('name')->sort()->values()->all())->toBe(['Kutu', 'Saat kordonu']);
});

test('save and print returns the receipt address once', function () {
    $equipment = accessoryEquipment();

    $response = $this->actingAs($this->admin)->post(route('panel.service.store'), [
        'equipment_id' => $equipment->id,
        'complaint' => 'Açılmıyor',
        'print' => '1',
    ]);

    $record = ServiceRecord::query()->sole();
    $response->assertRedirect(route('panel.service.index'));

    $this->withoutVite()->get(route('panel.service.index'))
        ->assertInertia(fn (Assert $page) => $page->hasFlash('receipt', route('panel.service.receipt', ['record' => $record->id, 'type' => 'intake', 'print' => 1])));
});
