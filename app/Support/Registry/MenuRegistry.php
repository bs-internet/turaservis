<?php

declare(strict_types=1);

namespace App\Support\Registry;

use App\Enums\UserType;
use App\Models\User;
use Illuminate\Container\Attributes\Singleton;

/**
 * Sidebar menüsünün tipli builder'ı. Çekirdek ve modüller, ilgili alanın
 * (`panel` / `app`) `{area}.menu.register` hook'una bağlanıp buraya yazar.
 *
 * Menü, her istekte kullanıcıya göre yeniden kurulur: yetki kontrolünden geçen
 * öğeler `order`'a göre sıralanır, boş gruplar gizlenir. Sonuç `navigation`
 * paylaşılan prop'u olarak Inertia ile paylaşılır.
 */
#[Singleton]
final class MenuRegistry
{
    /**
     * @var array<string, bool>
     */
    private array $registeredAreas = [];

    /**
     * @var array<string, array<string, array<string, mixed>>>
     */
    private array $groups = [];

    /**
     * Var olan öğelerin altına eklenenler: alan → üst öğe anahtarı → öğeler.
     *
     * @var array<string, array<string, array<string, array<string, mixed>>>>
     */
    private array $children = [];

    /**
     * Öğelere sonradan uygulanan değişiklikler: alan → öğe anahtarı → alanlar.
     *
     * @var array<string, array<string, array<string, mixed>>>
     */
    private array $updates = [];

    /**
     * Kaldırılan öğeler: alan → öğe anahtarı → (üst öğe anahtarı ya da '*' = her yerde).
     *
     * @var array<string, array<string, list<string>>>
     */
    private array $removed = [];

    public function group(string $area, string $key, string $label, int $order = 100): self
    {
        $this->groups[$area][$key] ??= [
            'key' => $key,
            'label' => $label,
            'order' => $order,
            'items' => [],
        ];

        // Var olan grubun etiketi/sırası güncellenebilsin.
        $this->groups[$area][$key]['label'] = $label;
        $this->groups[$area][$key]['order'] = $order;

        return $this;
    }

    /**
     * @param  array<string, mixed>  $item
     */
    public function add(string $area, string $group, array $item): self
    {
        if (! isset($item['key'])) {
            throw new \InvalidArgumentException('Menu item key is required.');
        }

        $this->groups[$area][$group] ??= [
            'key' => $group,
            'label' => ucfirst($group),
            'order' => 100,
            'items' => [],
        ];

        $this->groups[$area][$group]['items'][(string) $item['key']] = [
            'order' => 100,
            'permission' => null,
            'icon' => null,
            'href' => '#',
            'items' => [],
            ...$item,
        ];

        return $this;
    }

    /**
     * Var olan bir menü öğesinin altına öğe ekler (ör. modül Tanımlamalar'a
     * "Kontrol Maddeleri" ekler: `child('panel', 'panel.tools.definitions', [...])`).
     * Üst öğe hangi grupta olursa olsun bulunur; kayıt sırası önemsizdir.
     *
     * @param  array<string, mixed>  $item
     */
    public function child(string $area, string $parentKey, array $item): self
    {
        if (! isset($item['key'])) {
            throw new \InvalidArgumentException('Menu item key is required.');
        }

        $this->children[$area][$parentKey][(string) $item['key']] = $item;

        return $this;
    }

    /**
     * Var olan bir öğenin alanlarını değiştirir (ad, sıra, adres, simge, yetki):
     * ör. modül çekirdeğin bir öğesini yeniden adlandırır. Öğe hangi grupta ve
     * derinlikte olursa olsun bulunur; kayıt sırası önemsizdir. Öğe yoksa etkisizdir.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function update(string $area, string $key, array $attributes): self
    {
        unset($attributes['key'], $attributes['items']);
        $this->updates[$area][$key] = [...($this->updates[$area][$key] ?? []), ...$attributes];

        return $this;
    }

    /**
     * Bir öğeyi (alt öğeleriyle) menüden kaldırır; ör. modül çekirdeğin bir
     * sayfasını kendi sayfasıyla değiştirir. Kayıt sırası önemsizdir.
     */
    public function remove(string $area, string $key): self
    {
        $this->removed[$area][$key][] = '*';

        return $this;
    }

    /**
     * Bir öğeyi yalnız verilen üst öğenin altından kaldırır.
     */
    public function removeChild(string $area, string $parentKey, string $key): self
    {
        $this->removed[$area][$key][] = $parentKey;

        return $this;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function forUser(?User $user): array
    {
        $area = $this->areaForUser($user);

        if ($area === null) {
            return [];
        }

        return $this->forArea($area, $user);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function forArea(string $area, ?User $user): array
    {
        $this->registerArea($area);

        return collect($this->groups[$area] ?? [])
            ->sortBy('order')
            ->map(function (array $group) use ($user, $area): array {
                $group['items'] = collect($group['items'] ?? [])
                    ->map(fn (array $item): ?array => ($prepared = $this->prepare($item, $area, null)) === null ? null : $this->buildAuthorizedItem($prepared, $user))
                    ->filter()
                    ->sortBy('order')
                    ->values()
                    ->all();

                return $group;
            })
            ->filter(fn (array $group): bool => count($group['items']) > 0)
            ->values()
            ->all();
    }

    /**
     * Öğeye sonradan gelen değişiklikleri uygular: kaldırma, alan değişikliği,
     * modüllerin eklediği alt öğeler (aynı anahtarlı alt öğe yerine geçer).
     *
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>|null
     */
    private function prepare(array $item, string $area, ?string $parentKey): ?array
    {
        $key = (string) $item['key'];
        $removed = $this->removed[$area][$key] ?? [];

        if (in_array('*', $removed, true) || ($parentKey !== null && in_array($parentKey, $removed, true))) {
            return null;
        }

        $item = [...$item, ...($this->updates[$area][$key] ?? [])];

        $children = [];
        foreach ([...array_values($item['items'] ?? []), ...array_values($this->children[$area][$key] ?? [])] as $child) {
            $children[(string) $child['key']] = $child;
        }

        $item['items'] = array_values(array_filter(array_map(
            fn (array $child): ?array => $this->prepare($child, $area, $key),
            array_values($children),
        )));

        return $item;
    }

    private function registerArea(string $area): void
    {
        if (($this->registeredAreas[$area] ?? false) === true) {
            return;
        }

        $this->registeredAreas[$area] = true;

        hooks()->do("{$area}.menu.register", $this);
    }

    private function areaForUser(?User $user): ?string
    {
        if ($user === null) {
            return null;
        }

        return $user->user_type === UserType::Admin ? 'panel' : 'app';
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>|null
     */
    private function buildAuthorizedItem(array $item, ?User $user): ?array
    {
        $children = collect($item['items'] ?? [])
            ->map(fn (array $child): ?array => $this->buildAuthorizedItem($child, $user))
            ->filter()
            ->sortBy('order')
            ->values()
            ->all();

        $permission = $item['permission'] ?? null;
        $isAuthorized = $permission === null || $permission === '' || $user?->can($permission) === true;

        // Yetkisiz ve görünür alt öğesi olmayan dal gizlenir. Alt öğeleri olan
        // bir grup (kendi yetkisi olmasa da) hiçbir alt öğesi görünmüyorsa gizlenir.
        if ((! $isAuthorized || ($item['items'] ?? []) !== []) && count($children) === 0) {
            return null;
        }

        // Rozet: `count` verilmişse `callable(?User): ?int`; yalnız görünen öğe için
        // çalışır, sıfır ya da null rozet çizilmez (bkz. MenuCounts).
        $count = $item['count'] ?? null;

        if (is_callable($count)) {
            $count = $isAuthorized ? $count($user) : null;
        }

        return [
            'key' => $item['key'],
            'title' => $item['title'],
            'href' => $item['href'] ?? '#',
            'icon' => $item['icon'] ?? null,
            'permission' => $permission,
            'order' => $item['order'] ?? 100,
            // Bölüm giriş kartının açıklaması (isteğe bağlı).
            'description' => $item['description'] ?? null,
            'items' => $children,
            // false: alt öğeler sidebar'da açılır menü olmaz, öğe düz bağlantıdır
            // (alt sayfalar yalnız bölümün iç menüsünde).
            'collapsible' => $item['collapsible'] ?? true,
            // false: öğe sidebar'da hiç görünmez; yalnız bölüm (iç) menüsünün kaynağıdır.
            'sidebar' => ($item['sidebar'] ?? true) !== false,
            // Mobil alt çubuk: 'tab' = sekme, 'primary' = ortadaki ana eylem düğmesi;
            // null = yalnız menü çekmecesinde.
            'mobile' => in_array($item['mobile'] ?? null, ['tab', 'primary'], true) ? $item['mobile'] : null,
            'count' => is_int($count) && $count > 0 ? $count : null,
        ];
    }
}
