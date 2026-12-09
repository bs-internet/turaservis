<?php

declare(strict_types=1);

use App\Models\Setting;
use App\Models\User;
use App\Support\Permissions\PermissionRequirements;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;

/*
 * Bölüm giriş sayfaları: Genel Ayarlar, Tanımlamalar ve Sistem Araçları alt
 * sayfalarını kart olarak, durum satırıyla gösterir.
 */

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

test('the sidebar sections open their landing pages', function () {
    $this->actingAs($this->admin)
        ->get(route('panel.settings.general.overview'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('panel/settings/general/overview')
            // Firma bilgileri girilmemiş: kart uyarır.
            ->where('summaries', fn ($summaries): bool => $summaries['panel.settings.general.business.edit']['warning'] === true)
        );

    $this->get(route('panel.settings.service.overview'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('panel/settings/service/overview')->where('summaries', fn ($summaries): bool => isset($summaries['panel.settings.service.statuses.index'])));

    $this->get(route('panel.tools.definitions.overview'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('panel/tools/definitions/overview')->where('summaries', fn ($summaries): bool => isset($summaries['panel.tools.definitions.taxes.index'])));

    $this->get(route('panel.tools.overview'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('panel/tools/overview')->where('summaries', fn ($summaries): bool => isset($summaries['panel.tools.cache'])));
});

test('the service settings card shows the number format and the diagnosis rule', function () {
    Setting::query()->create(['key' => 'service_number_prefix', 'value' => 'AB', 'group' => 'general']);
    Setting::query()->create(['key' => 'service_number_year', 'value' => '0', 'group' => 'general']);
    Setting::query()->create(['key' => 'require_diagnosis', 'value' => '1', 'group' => 'general']);
    Cache::forget(Setting::CACHE_KEY);

    $this->actingAs($this->admin)
        ->get(route('panel.settings.service.overview'))
        ->assertInertia(fn (Assert $page) => $page->where('summaries', fn ($summaries): bool => $summaries['panel.settings.service.settings.edit']['text'] === 'AB-000001 · tespit zorunlu'));
});

test('modules add status lines through the summaries filter', function () {
    hooks()->filter('panel.tools.summaries', fn (array $summaries) => [...$summaries, 'panel.tools.ozel' => ['text' => 'Hazır', 'warning' => true]]);

    $this->actingAs($this->admin)
        ->get(route('panel.tools.overview'))
        ->assertInertia(fn (Assert $page) => $page->where('summaries', fn ($summaries): bool => $summaries['panel.tools.ozel'] === ['text' => 'Hazır', 'warning' => true]));
});

test('the service settings save on their own page', function () {
    $this->actingAs($this->admin)
        ->put(route('panel.settings.service.settings.update'), ['require_diagnosis' => '1'])
        ->assertSessionHasNoErrors();

    expect(Setting::get('require_diagnosis'))->toBe('1');

    $this->get(route('panel.settings.service.settings.edit'))
        ->assertInertia(fn (Assert $page) => $page->component('panel/settings/service/settings')->where('settings.require_diagnosis', '1'));
});

test('every page of a section requires its landing page permission', function () {
    $known = ['panel.settings.general.overview', 'panel.settings.general.edit', 'panel.settings.general.update', 'panel.tools.overview', 'panel.tools.cache', 'panel.tools.definitions.overview', 'panel.tools.definitions.taxes.index'];

    expect(PermissionRequirements::for('panel.settings.general.update', $known))->toContain(['panel.settings.general.edit'], ['panel.settings.general.overview'])
        ->and(PermissionRequirements::for('panel.tools.cache', $known))->toBe([['panel.tools.overview']])
        ->and(PermissionRequirements::for('panel.tools.definitions.taxes.index', $known))->toBe([['panel.tools.definitions.overview']])
        ->and(PermissionRequirements::for('panel.tools.overview', $known))->toBe([]);
});
