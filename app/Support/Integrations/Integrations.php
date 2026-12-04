<?php

declare(strict_types=1);

namespace App\Support\Integrations;

use App\Models\Integration;

/**
 * Modüllerin entegrasyon ayarlarını okuduğu tek yer. Kapalı ya da kurulu
 * olmayan (modülü kaldırılmış) entegrasyonun ayarı verilmez.
 */
final class Integrations
{
    public static function active(string $key): bool
    {
        return app(IntegrationRegistry::class)->has($key)
            && Integration::query()->where('key', $key)->where('is_active', true)->exists();
    }

    /**
     * Açık entegrasyonun ayarları; kapalıysa null.
     *
     * @return array<string, mixed>|null
     */
    public static function config(string $key): ?array
    {
        if (! app(IntegrationRegistry::class)->has($key)) {
            return null;
        }

        $integration = Integration::query()->where('key', $key)->where('is_active', true)->first();

        return $integration === null ? null : ($integration->config ?? []);
    }

    /**
     * Bir gruptaki açık entegrasyonların anahtarları (ör. 'Muhasebe').
     *
     * @return list<string>
     */
    public static function activeIn(string $category): array
    {
        $keys = [];

        foreach (app(IntegrationRegistry::class)->all() as $descriptor) {
            if ($descriptor->category === $category) {
                $keys[] = $descriptor->key;
            }
        }

        /** @var list<string> $active */
        $active = Integration::query()->whereIn('key', $keys)->where('is_active', true)->pluck('key')->values()->all();

        return $active;
    }
}
