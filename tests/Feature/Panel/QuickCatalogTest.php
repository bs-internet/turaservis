<?php

declare(strict_types=1);

use App\Enums\Status;
use App\Models\EquipmentBrand;
use App\Models\EquipmentCategory;
use App\Models\User;
use Spatie\Activitylog\Models\Activity;

/*
 * Servis kayıt / cihaz formunda "listede yok, ekle": marka ve kategori formdan
 * çıkmadan eklenir; aynı ad ikinci kez açılmaz.
 */

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

test('a missing brand is added from the form and returned as an option', function () {
    $response = $this->actingAs($this->admin)
        ->postJson(route('panel.equipment.quick.brand'), ['name' => '  Arçelik  '])
        ->assertOk()
        ->assertJsonStructure(['value', 'label']);

    $brand = EquipmentBrand::query()->findOrFail($response->json('value'));

    expect($brand->name)->toBe('Arçelik')
        ->and($brand->status)->toBe(Status::Active)
        ->and($response->json('label'))->toBe('Arçelik')
        ->and(Activity::query()->where('subject_id', $brand->id)->exists())->toBeTrue();
});

test('the same name returns the existing brand instead of a duplicate, and wakes a passive one', function () {
    $brand = EquipmentBrand::query()->create(['name' => 'Iphone', 'status' => Status::Passive]);

    $this->actingAs($this->admin)
        ->postJson(route('panel.equipment.quick.brand'), ['name' => 'ıPHONE'])
        ->assertOk()
        ->assertJson(['value' => $brand->id]);

    expect(EquipmentBrand::query()->count())->toBe(1)
        ->and($brand->fresh()->status)->toBe(Status::Active);
});

test('a missing category is added as a top level category', function () {
    $parent = EquipmentCategory::query()->create(['name' => 'Beyaz Eşya', 'parent_id' => null, 'status' => Status::Active]);
    // Alt kategori aynı adda olsa da üst kategori olarak yenisi açılır.
    EquipmentCategory::query()->create(['name' => 'Telefon', 'parent_id' => $parent->id, 'status' => Status::Active]);

    $response = $this->actingAs($this->admin)
        ->postJson(route('panel.equipment.quick.category'), ['name' => 'Telefon'])
        ->assertOk();

    $category = EquipmentCategory::query()->findOrFail($response->json('value'));

    expect($category->parent_id)->toBeNull()
        ->and($category->status)->toBe(Status::Active);

    $this->actingAs($this->admin)
        ->postJson(route('panel.equipment.quick.category'), ['name' => 'telefon'])
        ->assertJson(['value' => $category->id]);
});

test('a name is required', function () {
    $this->actingAs($this->admin)
        ->postJson(route('panel.equipment.quick.brand'), ['name' => '   '])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('name');
});

test('staff without the permission cannot add', function () {
    $staff = User::factory()->admin()->create();
    $staff->syncRoles(['Admin']);

    $this->actingAs($staff)
        ->postJson(route('panel.equipment.quick.brand'), ['name' => 'Yeni'])
        ->assertForbidden();

    expect(EquipmentBrand::query()->where('name', 'Yeni')->exists())->toBeFalse();
});
