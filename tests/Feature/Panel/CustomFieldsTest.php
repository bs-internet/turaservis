<?php

declare(strict_types=1);

use App\Models\Account;
use App\Models\CustomField;
use App\Models\EquipmentCategory;
use App\Models\ServiceRecord;
use App\Models\User;
use App\Services\Account\AccountProvisioner;
use App\Support\CustomFields\CustomFieldRegistry;
use App\Support\CustomFields\CustomFields;
use App\Support\Service\ServiceDocument;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

/*
 * Özel alanlar (çekirdek): müşteri, cihaz ve servis kaydına eklenir; cihaz ve
 * servis alanı kategoriye özel olabilir; müşteriye gösterilen alanlar fişte.
 */

beforeEach(function () {
    Notification::fake();
    $this->admin = User::factory()->admin()->create();
    $this->klima = EquipmentCategory::query()->create(['name' => 'Klima', 'status' => 'active']);
    $this->split = EquipmentCategory::query()->create(['name' => 'Split', 'parent_id' => $this->klima->id, 'status' => 'active']);
});

function customField(array $attributes): CustomField
{
    return CustomField::query()->create([...['type' => 'text', 'status' => 'active'], ...$attributes]);
}

function customFieldAccount(): Account
{
    return app(AccountProvisioner::class)->ensureForUser(User::factory()->member()->create());
}

test('fields are managed per entity; category and customer flags only where supported', function () {
    $this->actingAs($this->admin)
        ->post(route('panel.settings.service.fields.store'), [
            'entity' => 'equipment', 'label' => 'BTU', 'type' => 'select', 'options' => "9000\n12000\n\n12000",
            'equipment_category_id' => $this->klima->id, 'show_to_customer' => true, 'required' => true, 'status' => 'active',
        ])
        ->assertSessionHasNoErrors();
    $this->post(route('panel.settings.service.fields.store'), [
        'entity' => 'customer', 'label' => 'Doğum günü', 'type' => 'date',
        'equipment_category_id' => $this->klima->id, 'show_to_customer' => true, 'status' => 'active',
    ])->assertSessionHasNoErrors();
    $this->post(route('panel.settings.service.fields.store'), ['entity' => 'equipment', 'label' => 'Renk', 'type' => 'select', 'status' => 'active'])
        ->assertSessionHasErrors('options');
    $this->post(route('panel.settings.service.fields.store'), ['entity' => 'unknown', 'label' => 'x', 'type' => 'text', 'status' => 'active'])
        ->assertSessionHasErrors('entity');

    $btu = CustomField::query()->where('label', 'BTU')->sole();
    $birthday = CustomField::query()->where('label', 'Doğum günü')->sole();

    expect($btu->options)->toBe(['9000', '12000'])
        ->and($btu->required)->toBeTrue()
        ->and($birthday->equipment_category_id)->toBeNull()
        ->and($birthday->show_to_customer)->toBeFalse();

    $this->get(route('panel.settings.service.fields.index'))
        ->assertInertia(fn (Assert $page) => $page->component('panel/settings/service/fields')->has('fields', 2)
            // Çekirdeğin üç varlığı başta; kurulu modüller kendi varlığını ekleyebilir.
            ->where('entities.0.value', 'customer')
            ->where('entities.1.value', 'equipment')
            ->where('entities.2.value', 'service'));
});

test('a category field applies to the category and its sub categories only', function () {
    customField(['entity' => 'equipment', 'label' => 'BTU', 'equipment_category_id' => $this->klima->id, 'required' => true]);
    customField(['entity' => 'equipment', 'label' => 'Not']);

    expect(CustomFields::definitions('equipment', $this->split->id)->pluck('label')->all())->toEqualCanonicalizing(['BTU', 'Not'])
        ->and(CustomFields::definitions('equipment', null)->pluck('label')->all())->toBe(['Not']);

    $account = customFieldAccount();

    // Klima cihazında zorunlu; kategorisiz cihazda sorulmaz.
    $this->actingAs($this->admin)
        ->post(route('panel.equipment.store'), ['account_id' => $account->id, 'equipment_category_id' => $this->split->id, 'model' => 'X'])
        ->assertSessionHasErrors();
    $this->post(route('panel.equipment.store'), ['account_id' => $account->id, 'model' => 'Y'])->assertSessionHasNoErrors();
});

test('equipment, service and new customer values are saved at intake and shown', function () {
    $btu = customField(['entity' => 'equipment', 'label' => 'BTU', 'equipment_category_id' => $this->klima->id, 'show_to_customer' => true]);
    $gas = customField(['entity' => 'service', 'label' => 'Gaz dolumu', 'type' => 'boolean', 'show_to_customer' => true]);
    $secret = customField(['entity' => 'service', 'label' => 'Raf', 'show_to_customer' => false]);
    $vip = customField(['entity' => 'customer', 'label' => 'Kaynak']);

    $this->actingAs($this->admin)
        ->post(route('panel.service.store'), [
            'customer' => ['type' => 'individual', 'name' => 'Ayşe Yılmaz', 'custom_fields' => [$vip->id => 'Instagram']],
            'equipment' => ['equipment_category_id' => $this->split->id, 'model' => 'S1', 'custom_fields' => [$btu->id => '12000']],
            'complaint' => 'Soğutmuyor',
            'custom_fields' => [$gas->id => '1', $secret->id => 'A3'],
        ])
        ->assertSessionHasNoErrors();

    $record = ServiceRecord::query()->with('equipment')->sole();

    expect(CustomFields::values('equipment', $record->equipment_id))->toBe([$btu->id => '12000'])
        ->and(CustomFields::values('customer', $record->account_id))->toBe([$vip->id => 'Instagram'])
        ->and(CustomFields::display('service', $record->id))->toBe([
            ['label' => 'Gaz dolumu', 'value' => 'Evet'],
            ['label' => 'Raf', 'value' => 'A3'],
        ]);

    // Müşteriye yalnız işaretli alanlar: fiş ve takip.
    $section = ServiceDocument::make($record, ServiceDocument::TRACKING)['sections'][0];
    expect($section['title'])->toBe('Ek bilgiler')
        ->and($section['rows'])->toBe([['BTU', '12000'], ['Gaz dolumu', 'Evet']]);

    $this->get(route('panel.service.show', $record))
        ->assertInertia(fn (Assert $page) => $page
            ->where('customFieldValues', [$gas->id => '1', $secret->id => 'A3'])
            ->has('customFieldDisplay', 2));

    // Kayıt düzenlemede değişen alan günlüğe etiketiyle düşer.
    $this->patch(route('panel.service.update', $record), ['complaint' => 'Soğutmuyor', 'custom_fields' => [$secret->id => 'B1']])
        ->assertSessionHasNoErrors();
    expect(CustomFields::values('service', $record->id)[$secret->id])->toBe('B1');
});

test('anonymizing a customer removes their custom field values', function () {
    $field = customField(['entity' => 'customer', 'label' => 'Kaynak']);
    $member = User::factory()->member()->create();
    $account = app(AccountProvisioner::class)->ensureForUser($member);
    CustomFields::save(CustomFieldRegistry::CUSTOMER, $account->id, [$field->id => 'Instagram'], null);

    $this->actingAs($this->admin)->post(route('panel.members.anonymize', $member))->assertSessionHasNoErrors();

    expect(CustomFields::values('customer', $account->id))->toBe([]);
});

test('a module registers its own entity', function () {
    hooks()->action('custom-fields.entities.register', fn (CustomFieldRegistry $entities) => $entities->add('part', 'Parça', byCategory: true, source: 'depo'));

    expect(app(CustomFieldRegistry::class)->get('part'))->toMatchArray(['label' => 'Parça', 'by_category' => true]);

    $this->actingAs($this->admin)
        ->post(route('panel.settings.service.fields.store'), ['entity' => 'part', 'label' => 'Raf yeri', 'type' => 'text', 'status' => 'active'])
        ->assertSessionHasNoErrors();
});
