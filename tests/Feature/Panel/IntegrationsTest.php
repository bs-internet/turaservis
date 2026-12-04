<?php

declare(strict_types=1);

use App\Models\Integration;
use App\Models\User;
use App\Support\Integrations\IntegrationDescriptor;
use App\Support\Integrations\IntegrationField;
use App\Support\Integrations\IntegrationFieldType;
use App\Support\Integrations\IntegrationRegistry;
use App\Support\Integrations\Integrations;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Activitylog\Models\Activity;

/*
 * Entegrasyonlar: modül bildirir (IntegrationRegistry), ayarlar şifreli
 * saklanır, gizli alanlar ekrana dönmez, eksik ayarla açılmaz.
 */

beforeEach(function () {
    $this->withoutVite();
    $this->admin = User::factory()->admin()->create();

    hooks()->action(IntegrationRegistry::HOOK, function (IntegrationRegistry $integrations): void {
        $integrations->add(new IntegrationDescriptor(
            key: 'muhasebe-x',
            name: 'Muhasebe X',
            category: 'Muhasebe',
            fields: [
                new IntegrationField('company', 'Firma numarası', required: true),
                new IntegrationField('secret', 'API anahtarı', IntegrationFieldType::Secret, required: true),
                new IntegrationField('env', 'Ortam', IntegrationFieldType::Select, options: ['test' => 'Deneme', 'live' => 'Canlı'], default: 'test'),
                new IntegrationField('auto', 'Otomatik aktar', IntegrationFieldType::Toggle),
            ],
            source: 'muhasebe-x',
            test: fn (array $config) => $config['secret'] === 'dogru' ? null : 'Anahtar hatalı.',
        ));
    });
});

test('the screen lists installed integrations without secret values', function () {
    Integration::query()->create(['key' => 'muhasebe-x', 'name' => 'Muhasebe X', 'config' => ['company' => '42', 'secret' => 'gizli']]);

    $this->actingAs($this->admin)
        ->get(route('panel.settings.general.integrations.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('panel/settings/general/integrations')
            ->has('integrations', 1)
            ->where('integrations.0.values.company', '42')
            ->where('integrations.0.values.secret', '')
            ->where('integrations.0.saved.secret', true)
            ->where('integrations.0.configured', true)
            ->where('integrations.0.active', false)
            ->where('integrations.0.testable', true)
        );
});

test('settings are saved encrypted, a blank secret keeps the stored one, and changes are logged without values', function () {
    $this->actingAs($this->admin)
        ->put(route('panel.settings.general.integrations.update', 'muhasebe-x'), ['config' => ['company' => '42', 'secret' => 'ilk', 'env' => 'live', 'auto' => true]])
        ->assertSessionHasNoErrors();

    $raw = DB::table('integrations')->where('key', 'muhasebe-x')->value('config');
    expect($raw)->not->toContain('ilk');

    $this->put(route('panel.settings.general.integrations.update', 'muhasebe-x'), ['config' => ['company' => '43', 'secret' => '', 'env' => 'live']])
        ->assertSessionHasNoErrors();

    expect(Integration::query()->where('key', 'muhasebe-x')->sole()->config)
        ->toMatchArray(['company' => '43', 'secret' => 'ilk', 'env' => 'live', 'auto' => false]);

    $log = Activity::query()->where('log_name', 'panel.integration')->latest('id')->firstOrFail();
    expect(json_encode($log->properties))->not->toContain('ilk');
});

test('required fields and select options are validated', function () {
    $this->actingAs($this->admin)
        ->put(route('panel.settings.general.integrations.update', 'muhasebe-x'), ['config' => ['company' => '', 'secret' => '', 'env' => 'baska']])
        ->assertSessionHasErrors(['config.company', 'config.secret', 'config.env']);
});

test('an integration opens only when configured and modules read its settings only while open', function () {
    $this->actingAs($this->admin)
        ->patch(route('panel.settings.general.integrations.status', 'muhasebe-x'), ['active' => true])
        ->assertSessionHas('toast.type', 'warning');

    expect(Integrations::active('muhasebe-x'))->toBeFalse();

    $this->put(route('panel.settings.general.integrations.update', 'muhasebe-x'), ['config' => ['company' => '42', 'secret' => 'dogru']]);
    expect(Integrations::config('muhasebe-x'))->toBeNull();

    $this->patch(route('panel.settings.general.integrations.status', 'muhasebe-x'), ['active' => true])
        ->assertSessionHas('toast.type', 'success');

    expect(Integrations::active('muhasebe-x'))->toBeTrue()
        ->and(Integrations::config('muhasebe-x'))->toMatchArray(['company' => '42', 'secret' => 'dogru'])
        ->and(Integrations::activeIn('Muhasebe'))->toBe(['muhasebe-x']);

    $this->patch(route('panel.settings.general.integrations.status', 'muhasebe-x'), ['active' => false]);
    expect(Integrations::active('muhasebe-x'))->toBeFalse();
});

test('the connection test reports the module answer', function () {
    $this->actingAs($this->admin)
        ->put(route('panel.settings.general.integrations.update', 'muhasebe-x'), ['config' => ['company' => '42', 'secret' => 'yanlis']]);

    $this->post(route('panel.settings.general.integrations.test', 'muhasebe-x'))
        ->assertSessionHas('toast', ['type' => 'error', 'message' => 'Anahtar hatalı.']);

    $this->put(route('panel.settings.general.integrations.update', 'muhasebe-x'), ['config' => ['company' => '42', 'secret' => 'dogru']]);

    $this->post(route('panel.settings.general.integrations.test', 'muhasebe-x'))
        ->assertSessionHas('toast.type', 'success');
});

test('an integration whose module is not installed cannot be configured or read', function () {
    Integration::query()->create(['key' => 'kaldirilmis', 'name' => 'Eski', 'config' => ['a' => 'b'], 'is_active' => true]);

    $this->actingAs($this->admin)
        ->put(route('panel.settings.general.integrations.update', 'kaldirilmis'), ['config' => []])
        ->assertSessionHas('toast.type', 'warning');

    expect(Integrations::active('kaldirilmis'))->toBeFalse()
        ->and(Integrations::config('kaldirilmis'))->toBeNull();
});
