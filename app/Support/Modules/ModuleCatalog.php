<?php

declare(strict_types=1);

namespace App\Support\Modules;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Tanıtılan ek modüllerin listesi (Ayarlar → Eklentiler → "Tüm eklentiler").
 *
 * Liste uzaktaki JSON dosyasından ({@see self::URL}) çekilir ve bir saat
 * önbellekte tutulur; sayfa bunu ertelenmiş prop olarak alır, yani istek
 * sayfanın açılmasını bekletmez. Ulaşılamazsa son başarılı liste, o da yoksa
 * boş liste gösterilir (başarısız deneme de birkaç dakika önbelleklenir ki her
 * açılışta 3 sn beklenmesin); içerik yalnız bu dosyadan gelir.
 */
final class ModuleCatalog
{
    /** Ek modül listesi (turaservis.com/eklentiler.json). Biçim: `[{"key", "name", "description", "url"}, …]`. */
    public const URL = 'https://turaservis.com/eklentiler.json';

    /** Son başarılı uzak liste (bağlantı yokken gösterilir). */
    public const LAST_KEY = 'turaservis.module_catalog.last';

    /** Taze liste önbelleği; dolu olduğu sürece uzak sunucuya gidilmez. */
    public const FRESH_KEY = 'turaservis.module_catalog.fresh';

    private const FRESH_SECONDS = 3600;

    private const RETRY_SECONDS = 300;

    /**
     * @return list<array{key: string, name: string, description: ?string, url: ?string}>
     */
    public function entries(): array
    {
        /** @var list<array{key: string, name: string, description: ?string, url: ?string}>|null $fresh */
        $fresh = Cache::get(self::FRESH_KEY);

        if (is_array($fresh)) {
            return $fresh;
        }

        $remote = $this->fetch(self::URL);

        if ($remote !== null) {
            Cache::forever(self::LAST_KEY, $remote);
            Cache::put(self::FRESH_KEY, $remote, self::FRESH_SECONDS);

            return $remote;
        }

        /** @var list<array{key: string, name: string, description: ?string, url: ?string}>|null $last */
        $last = Cache::get(self::LAST_KEY);
        $last = is_array($last) ? $last : [];

        // Ulaşılamadı: bir süre son listeyle devam et, her açılışta yeniden deneme.
        Cache::put(self::FRESH_KEY, $last, self::RETRY_SECONDS);

        return $last;
    }

    /**
     * @return list<array{key: string, name: string, description: ?string, url: ?string}>|null
     */
    private function fetch(string $url): ?array
    {
        try {
            $response = Http::timeout(3)->acceptJson()->get($url);
        } catch (Throwable) {
            return null;
        }

        $data = $response->successful() ? $response->json() : null;

        // Düz liste ya da {"modules": [...]} kabul edilir.
        if (is_array($data) && is_array($data['modules'] ?? null)) {
            $data = $data['modules'];
        }

        return is_array($data) && array_is_list($data) ? $this->normalize($data) : null;
    }

    /**
     * @param  array<mixed>  $entries
     * @return list<array{key: string, name: string, description: ?string, url: ?string}>
     */
    private function normalize(array $entries): array
    {
        $list = [];

        foreach ($entries as $entry) {
            if (! is_array($entry) || ! is_string($entry['key'] ?? null) || $entry['key'] === '') {
                continue;
            }

            $description = is_string($entry['description'] ?? null) && $entry['description'] !== '' ? $entry['description'] : null;
            $url = is_string($entry['url'] ?? null) ? $entry['url'] : null;

            $list[] = [
                'key' => $entry['key'],
                'name' => is_string($entry['name'] ?? null) && $entry['name'] !== '' ? $entry['name'] : $entry['key'],
                'description' => $description,
                // Yalnız http(s) bağlantılar (javascript: vb. sayfaya sızmasın).
                'url' => $url !== null && preg_match('#^https?://#i', $url) === 1 ? $url : null,
            ];
        }

        return $list;
    }
}
