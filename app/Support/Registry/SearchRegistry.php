<?php

declare(strict_types=1);

namespace App\Support\Registry;

use App\Models\User;
use Closure;
use Illuminate\Container\Attributes\Singleton;
use Illuminate\Support\Facades\Route;

/**
 * Panelin genel araması (üst çubuktaki büyüteç / Ctrl+K). Her kaynak kendi
 * grubunu döner: servis kayıtları, müşteriler, cihazlar; modüller kendi
 * kaynaklarını (parça, teklif...) `panel.search.register` kancasında ekler:
 *
 *     hooks()->action('panel.search.register', function (SearchRegistry $search) {
 *         $search->add('parts', 'Parçalar', 'panel.parts.show', fn (string $term, int $limit) => Part::search($term)
 *             ->limit($limit)->get()
 *             ->map(fn (Part $p) => ['title' => $p->name, 'subtitle' => $p->code, 'url' => route('panel.parts.show', $p)]),
 *             icon: 'package', order: 40, source: 'parca');
 *     });
 *
 * Kaynak yalnız `permission` rotası tanımlı ve kullanıcının yetkisi varsa
 * aranır. Sonuç satırı: title, subtitle (isteğe bağlı), url, badge (isteğe bağlı).
 */
#[Singleton]
final class SearchRegistry
{
    public const HOOK = 'panel.search.register';

    /** Bir kaynaktan dönen en çok sonuç. */
    public const LIMIT = 5;

    /** @var array<string, array{key: string, title: string, permission: string, search: Closure, icon: string, order: int, source: string}> */
    private array $sources = [];

    private bool $registered = false;

    public function add(string $key, string $title, string $permission, Closure $search, string $icon = 'search', int $order = 100, string $source = 'core'): self
    {
        $this->sources[$key] = compact('key', 'title', 'permission', 'search', 'icon', 'order', 'source');

        return $this;
    }

    /**
     * @return list<array{key: string, title: string, icon: string, items: list<array<string, mixed>>}>
     */
    public function search(string $term, User $user): array
    {
        $this->register();

        $term = trim($term);

        if (mb_strlen($term) < 2) {
            return [];
        }

        $sources = collect($this->sources)
            ->filter(fn (array $source): bool => Route::has($source['permission']) && $user->can($source['permission']))
            ->sortBy('order');

        $groups = [];

        foreach ($sources as $source) {
            $items = collect(($source['search'])($term, self::LIMIT))
                ->take(self::LIMIT)
                ->map(fn (array $item): array => [
                    'title' => (string) ($item['title'] ?? ''),
                    'subtitle' => isset($item['subtitle']) ? (string) $item['subtitle'] : null,
                    'badge' => isset($item['badge']) ? (string) $item['badge'] : null,
                    'url' => (string) ($item['url'] ?? ''),
                ])
                ->filter(fn (array $item): bool => $item['title'] !== '' && $item['url'] !== '')
                ->values()
                ->all();

            if ($items !== []) {
                $groups[] = ['key' => $source['key'], 'title' => $source['title'], 'icon' => $source['icon'], 'items' => $items];
            }
        }

        return $groups;
    }

    private function register(): void
    {
        if ($this->registered) {
            return;
        }

        $this->registered = true;
        hooks()->do(self::HOOK, $this);
    }
}
