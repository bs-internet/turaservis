<?php

declare(strict_types=1);

use App\Models\Equipment;
use App\Models\ServiceRecord;
use App\Models\ServiceStatus;
use App\Models\User;
use App\Services\Account\AccountProvisioner;
use App\Support\Service\ServiceStatusRegistry;
use App\Support\Service\ServiceTransitions;
use Illuminate\Support\Facades\Notification;

/*
 * İşletmenin ara durumları (Servis Tanımları → Servis Durumları): İşlemde ile
 * Hazır arasına girer, işleme alınmış kayıtta seçilir; kullanılmamışsa silinir.
 */

beforeEach(function () {
    Notification::fake();
    $this->admin = User::factory()->admin()->create();
    app(ServiceStatusRegistry::class)->sync();
});

test('a custom status sits between in progress and ready and is offered after the record is taken in', function () {
    $this->actingAs($this->admin)
        ->post(route('panel.settings.service.statuses.store'), ['name' => 'Parça bekliyor', 'color' => 'amber'])
        ->assertSessionHasNoErrors();

    $status = ServiceStatus::query()->where('name', 'Parça bekliyor')->sole();

    expect($status->source)->toBe(ServiceStatusRegistry::CUSTOM)
        ->and($status->sort_order)->toBe(21);

    $member = User::factory()->member()->create();
    $account = app(AccountProvisioner::class)->ensureForUser($member);
    $this->post(route('panel.service.store'), [
        'equipment_id' => Equipment::factory()->create(['account_id' => $account->id])->id,
        'complaint' => 'x',
    ]);
    $record = ServiceRecord::query()->sole();

    expect(app(ServiceTransitions::class)->blockers($record, $status->code))->toBe(['Önce kaydı işleme alın.']);

    $this->post(route('panel.service.start', $record));
    $this->patch(route('panel.service.status', $record), ['status' => $status->code])->assertSessionHasNoErrors();

    expect($record->refresh()->statusCode())->toBe($status->code);

    // Kullanılan durum silinmez.
    $this->delete(route('panel.settings.service.statuses.destroy', $status))
        ->assertSessionHas('toast.type', 'warning');
    expect(ServiceStatus::query()->whereKey($status->id)->exists())->toBeTrue();
});

test('an unused custom status can be deleted, core statuses cannot', function () {
    $this->actingAs($this->admin)
        ->post(route('panel.settings.service.statuses.store'), ['name' => 'Dış serviste', 'color' => 'violet']);
    $status = ServiceStatus::query()->where('name', 'Dış serviste')->sole();

    $this->delete(route('panel.settings.service.statuses.destroy', $status))->assertSessionHas('toast.type', 'success');
    expect(ServiceStatus::query()->whereKey($status->id)->exists())->toBeFalse();

    $core = ServiceStatus::query()->where('code', 'in_progress')->sole();
    $this->delete(route('panel.settings.service.statuses.destroy', $core))->assertSessionHas('toast.type', 'warning');
    expect(ServiceStatus::query()->whereKey($core->id)->exists())->toBeTrue();
});
