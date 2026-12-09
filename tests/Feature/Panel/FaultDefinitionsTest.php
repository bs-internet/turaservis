<?php

declare(strict_types=1);

use App\Models\Equipment;
use App\Models\EquipmentCategory;
use App\Models\FaultDefinition;
use App\Models\ServiceRecord;
use App\Models\User;
use App\Services\Account\AccountProvisioner;
use App\Support\Service\Faults;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

/*
 * Tanımlı arızalar (Servis Tanımları): kategoriye özel olabilir, kayıt
 * açılırken seçilir ve ad olarak saklanır; fişte görünür.
 */

beforeEach(function () {
    Notification::fake();
    $this->admin = User::factory()->admin()->create();
});

function faultEquipment(?string $categoryId = null): Equipment
{
    $member = User::factory()->member()->create();
    $account = app(AccountProvisioner::class)->ensureForUser($member);

    return Equipment::factory()->create(['account_id' => $account->id, 'equipment_category_id' => $categoryId]);
}

test('faults are managed and offered by category, sub categories included', function () {
    $klima = EquipmentCategory::query()->create(['name' => 'Klima', 'status' => 'active']);
    $split = EquipmentCategory::query()->create(['name' => 'Split', 'parent_id' => $klima->id, 'status' => 'active']);

    $this->actingAs($this->admin)
        ->post(route('panel.settings.service.faults.store'), ['name' => 'Gaz kaçağı', 'equipment_category_id' => $klima->id, 'status' => 'active'])
        ->assertSessionHasNoErrors();
    $this->post(route('panel.settings.service.faults.store'), ['name' => 'Açılmıyor', 'equipment_category_id' => '', 'status' => 'active'])
        ->assertSessionHasNoErrors();
    // Aynı ad aynı kategoride bir kez.
    $this->post(route('panel.settings.service.faults.store'), ['name' => 'Açılmıyor', 'status' => 'active'])
        ->assertSessionHasErrors('name');

    $options = collect(Faults::options())->keyBy('name');

    expect($options['Açılmıyor']['category_ids'])->toBeNull()
        ->and($options['Gaz kaçağı']['category_ids'])->toEqualCanonicalizing([$klima->id, $split->id]);

    $this->get(route('panel.settings.service.faults.index'))
        ->assertInertia(fn (Assert $page) => $page->component('panel/settings/service/faults')->has('faults', 2));
});

test('intake takes selected faults instead of a written complaint and prints them', function () {
    $equipment = faultEquipment();

    $this->actingAs($this->admin)
        ->post(route('panel.service.store'), ['equipment_id' => $equipment->id, 'complaint' => ''])
        ->assertSessionHasErrors(['complaint' => 'Arızayı yazın ya da tanımlı arızalardan seçin.']);

    $this->post(route('panel.service.store'), ['equipment_id' => $equipment->id, 'faults' => ['Ekran kırık', 'Şarj olmuyor', 'ekran  KIRIK']])
        ->assertSessionHasNoErrors();

    $record = ServiceRecord::query()->sole();

    expect($record->faults)->toBe(['Ekran kırık', 'Şarj olmuyor'])
        ->and($record->complaint)->toBe('');

    $this->get(route('panel.service.receipt', ['record' => $record, 'type' => 'intake']))
        ->assertOk()
        ->assertSee('Ekran kırık, Şarj olmuyor');

    $this->patch(route('panel.service.update', $record), ['faults' => ['Ekran kırık'], 'complaint' => 'Düşürülmüş'])
        ->assertSessionHasNoErrors();

    expect($record->refresh()->faults)->toBe(['Ekran kırık'])
        ->and($record->complaint)->toBe('Düşürülmüş');
});

test('a renamed or deleted fault does not change past records', function () {
    $fault = FaultDefinition::query()->create(['name' => 'Ses yok', 'status' => 'active']);
    $this->actingAs($this->admin)->post(route('panel.service.store'), ['equipment_id' => faultEquipment()->id, 'faults' => ['Ses yok']]);

    $this->put(route('panel.settings.service.faults.update', $fault), ['name' => 'Hoparlör arızası', 'status' => 'active'])->assertSessionHasNoErrors();
    $this->delete(route('panel.settings.service.faults.destroy', $fault));

    expect(ServiceRecord::query()->sole()->faults)->toBe(['Ses yok'])
        ->and(FaultDefinition::query()->count())->toBe(0);
});
