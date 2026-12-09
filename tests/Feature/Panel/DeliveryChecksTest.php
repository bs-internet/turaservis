<?php

declare(strict_types=1);

use App\Models\Equipment;
use App\Models\EquipmentCategory;
use App\Models\FaultDefinition;
use App\Models\ServiceCheck;
use App\Models\ServiceRecord;
use App\Models\User;
use App\Services\Account\AccountProvisioner;
use App\Support\Service\ServiceTransitions;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

/*
 * Teslim öncesi kontrol (Servis Tanımları → Teslim Öncesi Kontrol): kayıt
 * "Hazır"a geçerken kayda uyan maddelerin hepsi işaretlenir ve kayda yazılır.
 * Madde yoksa hiçbir şey sorulmaz.
 */

beforeEach(function () {
    Notification::fake();
    $this->admin = User::factory()->admin()->create();
    $this->actingAs($this->admin);
});

function checkRecord(?string $categoryId = null): ServiceRecord
{
    $member = User::factory()->member()->create();
    $account = app(AccountProvisioner::class)->ensureForUser($member);
    $equipment = Equipment::factory()->create(['account_id' => $account->id, 'equipment_category_id' => $categoryId]);

    test()->post(route('panel.service.store'), ['equipment_id' => $equipment->id, 'complaint' => 'Arıza'])->assertSessionHasNoErrors();
    $record = ServiceRecord::query()->where('equipment_id', $equipment->id)->sole();
    test()->post(route('panel.service.start', $record))->assertSessionHasNoErrors();

    return $record->refresh();
}

function readyOption(ServiceRecord $record): array
{
    return collect(app(ServiceTransitions::class)->options($record->refresh()))->firstWhere('code', 'ready');
}

test('check items are managed in service definitions and scoped by category', function () {
    $klima = EquipmentCategory::query()->create(['name' => 'Klima', 'status' => 'active']);
    $split = EquipmentCategory::query()->create(['name' => 'Split', 'parent_id' => $klima->id, 'status' => 'active']);

    $this->post(route('panel.settings.service.checks.store'), ['name' => 'Test çalıştırması yapıldı', 'status' => 'active'])
        ->assertSessionHasNoErrors();
    $this->post(route('panel.settings.service.checks.store'), ['name' => 'Gaz basıncı ölçüldü', 'equipment_category_id' => $klima->id, 'status' => 'active'])
        ->assertSessionHasNoErrors();
    $this->post(route('panel.settings.service.checks.store'), ['name' => 'Eski madde', 'status' => 'passive'])
        ->assertSessionHasNoErrors();

    expect(FaultDefinition::query()->where('kind', FaultDefinition::CHECK)->count())->toBe(3);

    $this->get(route('panel.settings.service.checks.index'))
        ->assertInertia(fn (Assert $page) => $page->component('panel/settings/service/faults')->where('kind', 'check')->has('faults', 3));

    // Alt kategorideki cihaz üst kategorinin maddesini de alır; pasif madde sorulmaz.
    expect(readyOption(checkRecord($split->id))['checks'])->toBe(['Gaz basıncı ölçüldü', 'Test çalıştırması yapıldı'])
        ->and(readyOption(checkRecord())['checks'])->toBe(['Test çalıştırması yapıldı']);
});

test('moving to ready asks for every item and stores the check', function () {
    FaultDefinition::query()->create(['kind' => 'check', 'name' => 'Su kaçağı yok', 'status' => 'active']);
    FaultDefinition::query()->create(['kind' => 'check', 'name' => 'Test çalıştırması yapıldı', 'status' => 'active']);
    $record = checkRecord();

    $option = readyOption($record);
    expect($option['fields'])->toBeTrue()
        ->and($option['checks'])->toHaveCount(2);

    $this->patch(route('panel.service.status', $record), ['status' => 'ready'])
        ->assertSessionHasErrors(['checks' => 'Bütün kontrol maddelerini işaretleyin.']);
    $this->patch(route('panel.service.status', $record), ['status' => 'ready', 'checks' => ['Su kaçağı yok']])
        ->assertSessionHasErrors(['checks' => 'Bütün kontrol maddelerini işaretleyin.']);
    $this->patch(route('panel.service.status', $record), ['status' => 'ready', 'checks' => ['Su kaçağı yok', 'Uydurma']])
        ->assertSessionHasErrors('checks.1');

    expect($record->refresh()->statusCode())->toBe('in_progress');

    $this->patch(route('panel.service.status', $record), [
        'status' => 'ready', 'checks' => ['Test çalıştırması yapıldı', 'Su kaçağı yok'], 'check_note' => 'Basınç 1,5 bar',
    ])->assertSessionHasNoErrors();

    $check = ServiceCheck::query()->sole();
    expect($record->refresh()->statusCode())->toBe('ready')
        ->and($check->items)->toBe(['Test çalıştırması yapıldı', 'Su kaçağı yok'])
        ->and($check->note)->toBe('Basınç 1,5 bar')
        ->and($check->user_id)->toBe($this->admin->id);

    $this->get(route('panel.service.show', $record))
        ->assertInertia(fn (Assert $page) => $page
            ->where('deliveryCheck.items', ['Test çalıştırması yapıldı', 'Su kaçağı yok'])
            ->where('deliveryCheck.user', $this->admin->name));

    // İşleme geri alınıp yeniden Hazır'a geçince yeni kontrol açılır.
    $this->patch(route('panel.service.status', $record), ['status' => 'in_progress'])->assertSessionHasNoErrors();
    $this->patch(route('panel.service.status', $record), ['status' => 'ready', 'checks' => ['Su kaçağı yok', 'Test çalıştırması yapıldı']])
        ->assertSessionHasNoErrors();

    expect(ServiceCheck::query()->count())->toBe(2);
});

test('without check items nothing is asked', function () {
    $record = checkRecord();

    expect(readyOption($record)['fields'])->toBeFalse()
        ->and(readyOption($record)['checks'])->toBe([]);

    $this->patch(route('panel.service.status', $record), ['status' => 'ready'])->assertSessionHasNoErrors();

    expect($record->refresh()->statusCode())->toBe('ready')
        ->and(ServiceCheck::query()->count())->toBe(0);
});

test('the api asks for the same checks', function () {
    FaultDefinition::query()->create(['kind' => 'check', 'name' => 'Test çalıştırması yapıldı', 'status' => 'active']);
    $record = checkRecord();
    $token = $this->admin->createToken('test', ['read', 'write'])->plainTextToken;

    $detail = $this->withToken($token)->getJson("/api/v1/service/{$record->id}")->assertOk();

    expect($detail->json('data.delivery_check'))->toBeNull()
        ->and(collect($detail->json('data.transitions'))->firstWhere('code', 'ready')['checks'] ?? null)->toBe(['Test çalıştırması yapıldı']);

    $this->withToken($token)->patchJson("/api/v1/service/{$record->id}/status", ['status' => 'ready'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('checks');

    $this->withToken($token)->patchJson("/api/v1/service/{$record->id}/status", ['status' => 'ready', 'checks' => ['Test çalıştırması yapıldı']])
        ->assertOk();

    $this->withToken($token)->getJson("/api/v1/service/{$record->id}")
        ->assertJsonPath('data.delivery_check.items', ['Test çalıştırması yapıldı']);
});
