<?php

declare(strict_types=1);

use App\Enums\ServiceStatusCode;
use App\Models\Equipment;
use App\Models\ServiceRecord;
use App\Models\Setting;
use App\Models\User;
use App\Services\Account\AccountProvisioner;
use App\Services\Panel\Service\ServiceRecordService;
use App\Support\Service\ServiceDocument;
use App\Support\Service\ServiceTransitions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

/*
 * Arıza tespiti (çekirdek): işleme alınmış açık kayıtta girilir, her giriş yeni
 * sürümdür; bulgu ve yapılacak iş müşteriye görünür, iç not görünmez.
 */

beforeEach(function () {
    Notification::fake();
    $this->admin = User::factory()->admin()->create();

    $member = User::factory()->member()->create();
    $account = app(AccountProvisioner::class)->ensureForUser($member);
    $account->update(['title' => $member->name]);

    $this->actingAs($this->admin)->post(route('panel.service.store'), [
        'equipment_id' => Equipment::factory()->create(['account_id' => $account->id])->id,
        'complaint' => 'Açılmıyor',
    ])->assertSessionHasNoErrors();

    $this->record = ServiceRecord::query()->sole();
});

function diagnose(ServiceRecord $record, array $data): void
{
    test()->post(route('panel.service.diagnosis.store', $record), $data);
}

test('a diagnosis needs the record to be taken into work', function () {
    diagnose($this->record, ['finding' => 'Güç kartı arızalı']);

    expect($this->record->diagnoses()->count())->toBe(0);

    $this->get(route('panel.service.show', $this->record))
        ->assertInertia(fn (Assert $page) => $page->where('diagnosisBlocker', 'Tespit girmek için önce kaydı işleme alın.'));
});

test('every save is a new revision and the earlier one stays as history', function () {
    $this->post(route('panel.service.start', $this->record));

    diagnose($this->record, ['finding' => 'Güç kartı arızalı', 'work' => 'Kart değişecek', 'internal_note' => 'C12 şişmiş']);
    diagnose($this->record, ['finding' => 'Güç kartı ve fan arızalı', 'work' => 'Kart ve fan değişecek']);

    expect($this->record->diagnoses()->pluck('revision')->all())->toBe([2, 1])
        ->and($this->record->diagnosis->finding)->toBe('Güç kartı ve fan arızalı');

    $this->get(route('panel.service.show', $this->record))
        ->assertInertia(fn (Assert $page) => $page
            ->where('diagnosisBlocker', null)
            ->has('record.data.diagnoses', 2)
            ->where('record.data.diagnoses.0.revision', 2)
            ->where('record.data.diagnoses.1.internal_note', 'C12 şişmiş')
        );

    $this->assertDatabaseHas('activity_log', ['event' => 'diagnosed', 'subject_id' => $this->record->id]);
});

test('the finding is required', function () {
    $this->post(route('panel.service.start', $this->record));

    $this->post(route('panel.service.diagnosis.store', $this->record), ['finding' => ''])
        ->assertSessionHasErrors('finding');
});

test('customers see the finding and the work but never the internal note', function () {
    $this->post(route('panel.service.start', $this->record));
    diagnose($this->record, ['finding' => 'Güç kartı arızalı', 'work' => 'Kart değişecek', 'internal_note' => 'C12 şişmiş']);

    $this->patch(route('panel.service.status', $this->record), ['status' => 'ready'])->assertSessionHasNoErrors();
    $this->post(route('panel.service.deliver', $this->record), ['recipient_name' => 'Ayşe'])->assertSessionHasNoErrors();

    $record = $this->record->fresh();

    expect(ServiceDocument::make($record, ServiceDocument::TRACKING)['diagnosis'])->toBe(['finding' => 'Güç kartı arızalı', 'work' => 'Kart değişecek'])
        // Kabul fişi tespitten öncedir.
        ->and(ServiceDocument::make($record, ServiceDocument::INTAKE)['diagnosis'])->toBeNull();

    $this->get(route('panel.service.receipt', ['record' => $record, 'type' => 'delivery']))
        ->assertOk()
        ->assertSee('Güç kartı arızalı')
        ->assertSee('Kart değişecek')
        ->assertDontSee('C12 şişmiş');
});

test('closed records cannot be diagnosed', function () {
    $this->post(route('panel.service.cancel', $this->record), ['text' => 'Müşteri vazgeçti']);

    diagnose($this->record, ['finding' => 'x']);

    expect($this->record->diagnoses()->count())->toBe(0);
});

test('a ready record cannot be diagnosed; back in work it can', function () {
    $this->post(route('panel.service.start', $this->record));
    diagnose($this->record, ['finding' => 'Güç kartı arızalı']);
    app(ServiceRecordService::class)->changeStatus($this->record->fresh(), ServiceStatusCode::Ready->value, null, $this->admin);

    diagnose($this->record, ['finding' => 'Değişti']);

    expect($this->record->diagnoses()->count())->toBe(1);
    $this->get(route('panel.service.show', $this->record))
        ->assertInertia(fn (Assert $page) => $page->where('diagnosisBlocker', 'Kayıt hazır; tespiti değiştirmek için durumu "İşlemde"ye alın.'));
});

test('a module can lock the diagnosis in its own state', function () {
    $this->post(route('panel.service.start', $this->record));
    hooks()->filter('service.diagnosis.blockers', fn (array $blockers): array => [...$blockers, 'Onay bekleniyor.']);

    diagnose($this->record, ['finding' => 'x']);

    expect($this->record->diagnoses()->count())->toBe(0)
        ->and(app(ServiceTransitions::class)->diagnosisBlocker($this->record->fresh()))->toBe('Onay bekleniyor.');
});

test('the setting makes a diagnosis required before ready, default off', function () {
    $this->post(route('panel.service.start', $this->record));
    $transitions = app(ServiceTransitions::class);

    expect($transitions->blockers($this->record->fresh(), 'ready'))->toBe([]);

    Setting::query()->create(['key' => 'require_diagnosis', 'value' => '1', 'group' => 'general']);
    Cache::forget(Setting::CACHE_KEY);

    expect($transitions->blockers($this->record->fresh(), 'ready'))->toBe(['"Hazır" için önce arıza tespitini girin.']);

    diagnose($this->record, ['finding' => 'Güç kartı arızalı']);

    expect($transitions->blockers($this->record->fresh(), 'ready'))->toBe([]);
});
