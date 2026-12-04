<?php

declare(strict_types=1);

namespace App\Services\Panel\Settings\Integrations;

use App\Events\Panel\Settings\Integrations\IntegrationUpdatedEvent;
use App\Exceptions\IntegrationGuardException;
use App\Models\Integration;
use App\Models\User;
use App\Support\Integrations\IntegrationDescriptor;
use App\Support\Integrations\IntegrationFieldType;
use App\Support\Integrations\IntegrationRegistry;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Entegrasyon ayarlarının kaydı, açılıp kapatılması ve bağlantı sınaması.
 * Gizli alanlar (şifre, anahtar) ekrana gönderilmez; formda boş bırakılırsa
 * kayıtlı değer korunur.
 */
final class IntegrationService
{
    public function __construct(private readonly IntegrationRegistry $registry) {}

    /**
     * Ekran için: kurulu entegrasyonlar, kayıtlı (gizli olmayan) değerleriyle.
     *
     * @return list<array<string, mixed>>
     */
    public function list(): array
    {
        $stored = Integration::query()->with('updater:id,name')->get()->keyBy('key');

        return array_map(function (IntegrationDescriptor $descriptor) use ($stored): array {
            /** @var Integration|null $integration */
            $integration = $stored->get($descriptor->key);
            $config = $integration?->config ?? [];

            $values = [];
            $saved = [];

            foreach ($descriptor->fields as $field) {
                $has = isset($config[$field->key]) && $config[$field->key] !== '' && $config[$field->key] !== null;
                $saved[$field->key] = $has;
                $values[$field->key] = $field->isSecret() ? '' : ($config[$field->key] ?? $field->default);
            }

            return [
                'key' => $descriptor->key,
                'name' => $descriptor->name,
                'category' => $descriptor->category,
                'description' => $descriptor->description,
                'website' => $descriptor->website,
                'fields' => array_map(fn ($field) => $field->toArray(), $descriptor->fields),
                'values' => $values,
                'saved' => $saved,
                'configured' => $descriptor->isConfigured($config),
                'active' => (bool) $integration?->is_active,
                'testable' => $descriptor->test !== null,
                'updated_at' => $integration?->updated_at?->toIso8601String(),
                'updated_by' => $integration?->updater?->name,
            ];
        }, $this->registry->all());
    }

    /**
     * Formun doğrulama kuralları (`config.{alan}`).
     *
     * @return array<string, mixed>
     */
    public function rules(string $key): array
    {
        $descriptor = $this->descriptor($key);
        $config = Integration::query()->where('key', $key)->first()?->config ?? [];
        $rules = ['config' => ['array']];

        foreach ($descriptor->fields as $field) {
            $rules['config.'.$field->key] = $field->rules(isset($config[$field->key]) && $config[$field->key] !== '');
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(string $key): array
    {
        $attributes = [];

        foreach ($this->descriptor($key)->fields as $field) {
            $attributes['config.'.$field->key] = mb_strtolower($field->label);
        }

        return $attributes;
    }

    /**
     * @param  array<string, mixed>  $input  doğrulanmış `config`
     */
    public function save(string $key, array $input, User $causer): Integration
    {
        $descriptor = $this->descriptor($key);

        return DB::transaction(function () use ($descriptor, $input, $causer): Integration {
            $integration = Integration::query()->lockForUpdate()->firstOrNew(['key' => $descriptor->key]);
            $config = $integration->config ?? [];

            foreach ($descriptor->fields as $field) {
                $value = $input[$field->key] ?? null;

                // Boş gizli alan: kayıtlı değer korunur.
                if ($field->isSecret() && ($value === null || $value === '')) {
                    continue;
                }

                $config[$field->key] = $field->type === IntegrationFieldType::Toggle ? (bool) $value : $value;
            }

            // Bildirilmeyen (eski sürümden kalan) alanlar atılır.
            $config = array_intersect_key($config, array_flip(array_map(fn ($field) => $field->key, $descriptor->fields)));

            $integration->fill([
                'name' => $descriptor->name,
                'config' => $config,
                'updated_by' => $causer->id,
            ]);

            // Zorunlu ayarı silinen açık entegrasyon kapanır.
            $deactivated = $integration->is_active && ! $descriptor->isConfigured($config);

            if ($deactivated) {
                $integration->is_active = false;
            }

            $integration->save();

            IntegrationUpdatedEvent::dispatch($integration, IntegrationUpdatedEvent::SETTINGS, $causer);

            if ($deactivated) {
                IntegrationUpdatedEvent::dispatch($integration, IntegrationUpdatedEvent::DEACTIVATED, $causer);
            }

            return $integration;
        });
    }

    public function setActive(string $key, bool $active, User $causer): Integration
    {
        $descriptor = $this->descriptor($key);

        return DB::transaction(function () use ($descriptor, $active, $causer): Integration {
            $integration = Integration::query()->lockForUpdate()->firstOrNew(['key' => $descriptor->key], ['name' => $descriptor->name]);

            if ($active && ! $descriptor->isConfigured($integration->config ?? [])) {
                throw new IntegrationGuardException(__(':name için önce zorunlu ayarları kaydedin.', ['name' => $descriptor->name]));
            }

            if ($integration->exists && $integration->is_active === $active) {
                return $integration;
            }

            $integration->fill([
                'name' => $descriptor->name,
                'is_active' => $active,
                'activated_at' => $active ? now() : $integration->activated_at,
                'updated_by' => $causer->id,
            ])->save();

            IntegrationUpdatedEvent::dispatch($integration, $active ? IntegrationUpdatedEvent::ACTIVATED : IntegrationUpdatedEvent::DEACTIVATED, $causer);

            return $integration;
        });
    }

    /**
     * Kayıtlı ayarlarla bağlantıyı sınar; sorun yoksa null, varsa ileti.
     */
    public function test(string $key): ?string
    {
        $descriptor = $this->descriptor($key);

        if ($descriptor->test === null) {
            throw new IntegrationGuardException(__(':name bağlantı sınaması sunmuyor.', ['name' => $descriptor->name]));
        }

        $config = Integration::query()->where('key', $key)->first()?->config ?? [];

        if (! $descriptor->isConfigured($config)) {
            return __('Önce zorunlu ayarları kaydedin.');
        }

        try {
            return ($descriptor->test)($config);
        } catch (Throwable $e) {
            report($e);

            return __('Bağlantı sınanamadı: :error', ['error' => $e->getMessage()]);
        }
    }

    private function descriptor(string $key): IntegrationDescriptor
    {
        return $this->registry->get($key)
            ?? throw new IntegrationGuardException(__('Bu entegrasyon kurulu değil.'));
    }
}
