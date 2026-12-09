<?php

declare(strict_types=1);

namespace App\Support\Registry;

use Closure;
use Illuminate\Container\Attributes\Singleton;
use Illuminate\Contracts\Auth\Access\Authorizable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use InvalidArgumentException;

/**
 * Modüllerin servis / müşteri / cihaz ekranlarına çekirdeğe dokunmadan
 * eklediği parçalar. Modül `panel.extensions.register` kancasına bağlanıp
 * buraya yazar; çekirdek ekranlar buradan okur.
 *
 * Hedefler: `service` (servis kaydı), `customer` (müşteri; model Account),
 * `equipment` (cihaz). Ayrı sayfa olarak açılan sekme (`tab()`) yalnız servis
 * kaydında vardır; müşteri ve cihaz kartında modül bölümü ön yüzden eklenir
 * (`registerTab('customer', …)`, `<Slot name="equipment.show">`) ve verisini
 * `detail()` ile alır. Müşteri listesinin sorgusu müşteriye (Account) uygulanır.
 *
 * ```php
 * hooks()->action('panel.extensions.register', function (ExtensionRegistry $ext): void {
 *     // Servis kaydına ayrı sayfa olarak açılan sekme (rota adı = yetki).
 *     $ext->tab('service', 'quotes', 'Teklifler', 'panel.quotes.index', icon: 'fileText', order: 50,
 *         count: fn (ServiceRecord $record) => $record->quotes()->count());
 *
 *     // Detay sayfasına veri: ön yüzde `extensions.quotes` olarak okunur
 *     // (müşteri sekmesi, servis Genel kartı, cihaz bölümü yuvaları bunu kullanır).
 *     $ext->detail('customer', 'quotes', fn (Account $customer) => QuoteSummary::for($customer));
 *
 *     // Listeye sütun, filtre ve sorgu daraltması.
 *     $ext->column('service', 'technician', 'Teknisyen', fn (ServiceRecord $r) => $r->assignment?->user?->name);
 *     $ext->filter('service', 'technician', 'Teknisyen', fn () => [['value' => '…', 'label' => '…']],
 *         fn (Builder $query, string $value) => $query->whereHas('assignment', fn ($q) => $q->where('user_id', $value)));
 *     $ext->query('service', fn (Builder $query, Request $request) => …);
 *
 *     // Satıra eylem bağlantısı (rota kaydı parametre olarak alır).
 *     $ext->action('service', 'quote', 'Teklif hazırla', 'panel.quotes.create', icon: 'fileText');
 * });
 * ```
 *
 * Sekme ve eylemler rota yetkisiyle süzülür (rota adı = yetki adı); sütun ve
 * filtrelere isteğe bağlı `permission` verilebilir.
 */
#[Singleton]
final class ExtensionRegistry
{
    public const HOOK = 'panel.extensions.register';

    /**
     * `tracking` (müşterinin takip sayfası; verisi herkese açıktır, bağlantıyı
     * bilen görür) ve `app-service` (üye alanındaki servis detayı) yalnız
     * `detail()` kabul eder: buraya iç not, personel adı gibi veri konmaz.
     */
    public const TARGETS = ['service', 'customer', 'equipment', 'tracking', 'app-service'];

    private bool $booted = false;

    /** @var array<string, array<string, array{key: string, title: string, route: string, icon: ?string, order: int, count: ?Closure}>> */
    private array $tabs = [];

    /** @var array<string, array<string, Closure>> */
    private array $details = [];

    /** @var array<string, array<string, array{key: string, title: string, value: Closure, order: int, permission: ?string}>> */
    private array $columns = [];

    /** @var array<string, array<string, array{key: string, label: string, options: Closure|array<int, array{value: string, label: string}>, apply: Closure, permission: ?string}>> */
    private array $filters = [];

    /** @var array<string, list<Closure>> */
    private array $queries = [];

    /** @var array<string, array<string, array{key: string, label: string, route: string, icon: ?string, order: int, visible: ?Closure}>> */
    private array $actions = [];

    public function tab(string $target, string $key, string $title, string $route, ?string $icon = null, int $order = 100, ?Closure $count = null): self
    {
        if ($target !== 'service') {
            throw new InvalidArgumentException('Sayfa sekmesi yalnız servis kaydına eklenir; müşteri ve cihaz kartı için ön yüzde registerTab() / Slot kullanın.');
        }

        $this->tabs[$this->target($target)][$key] = compact('key', 'title', 'route', 'icon', 'order', 'count');

        return $this;
    }

    public function detail(string $target, string $key, Closure $resolver): self
    {
        $this->details[$this->target($target)][$key] = $resolver;

        return $this;
    }

    /**
     * @param  Closure|null  $prefetch  sayfadaki satırların hepsiyle bir kez çağrılır
     *                                  (`fn (Collection $models) => $models->loadMissing(…)`);
     *                                  değerler satır başına sorgu atmadan okunur.
     */
    public function column(string $target, string $key, string $title, Closure $value, int $order = 100, ?string $permission = null, ?Closure $prefetch = null): self
    {
        $this->columns[$this->target($target)][$key] = compact('key', 'title', 'value', 'order', 'permission', 'prefetch');

        return $this;
    }

    /**
     * @param  Closure|array<int, array{value: string, label: string}>  $options
     */
    public function filter(string $target, string $key, string $label, Closure|array $options, Closure $apply, ?string $permission = null): self
    {
        $this->filters[$this->target($target)][$key] = compact('key', 'label', 'options', 'apply', 'permission');

        return $this;
    }

    public function query(string $target, Closure $callback): self
    {
        $this->queries[$this->target($target)][] = $callback;

        return $this;
    }

    public function action(string $target, string $key, string $label, string $route, ?string $icon = null, int $order = 100, ?Closure $visible = null): self
    {
        $this->actions[$this->target($target)][$key] = compact('key', 'label', 'route', 'icon', 'order', 'visible');

        return $this;
    }

    // ---- Çekirdek ekranların okuduğu taraf ----

    /**
     * Detay sayfasına eklenen sekmeler (yetkiye göre süzülmüş, sıralı).
     *
     * @return list<array{key: string, title: string, href: string, icon: ?string, order: int, count: ?int}>
     */
    public function tabsFor(string $target, Model $model, ?Authorizable $user): array
    {
        $this->boot();

        return collect($this->tabs[$target] ?? [])
            ->filter(fn (array $tab): bool => Route::has($tab['route']) && $this->allowed($user, $tab['route']))
            ->sortBy('order')
            ->map(fn (array $tab): array => [
                'key' => $tab['key'],
                'title' => $tab['title'],
                'href' => route($tab['route'], $model),
                'icon' => $tab['icon'],
                'order' => $tab['order'],
                'count' => $tab['count'] === null ? null : (int) ($tab['count'])($model),
            ])
            ->values()
            ->all();
    }

    /**
     * Detay sayfasına modüllerin eklediği veri (`extensions` prop'u).
     *
     * @return array<string, mixed>
     */
    public function detailFor(string $target, Model $model, Request $request): array
    {
        $this->boot();

        return collect($this->details[$target] ?? [])
            ->map(fn (Closure $resolver): mixed => $resolver($model, $request))
            ->all();
    }

    /**
     * Bu istekte listeyi değiştiren bir modül daraltması ya da seçili filtre var mı?
     */
    public function altersList(string $target, Request $request): bool
    {
        $this->boot();

        if (($this->queries[$target] ?? []) !== []) {
            return true;
        }

        foreach ($this->visibleFilters($target, $request->user()) as $filter) {
            $value = $request->query('x_'.$filter['key']);

            if (is_string($value) && $value !== '') {
                return true;
            }
        }

        return false;
    }

    /** Hedefte modül kapsamı (query) var mı. */
    public function hasScope(string $target): bool
    {
        $this->boot();

        return ($this->queries[$target] ?? []) !== [];
    }

    /**
     * Yalnız modül kapsamları (filtreler değil): listenin dışında da geçerlidir
     * (kayıt sayfası, pano, genel arama). Ör. Ekip: teknisyen yalnız kendi kayıtları.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public function applyScope(string $target, Builder $query, Request $request): Builder
    {
        $this->boot();

        foreach ($this->queries[$target] ?? [] as $callback) {
            $callback($query, $request);
        }

        return $query;
    }

    /**
     * Liste sorgusuna modüllerin daraltmaları ve seçili filtreleri uygulanır.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public function applyList(string $target, Builder $query, Request $request): Builder
    {
        $this->boot();

        foreach ($this->queries[$target] ?? [] as $callback) {
            $callback($query, $request);
        }

        foreach ($this->visibleFilters($target, $request->user()) as $filter) {
            $value = $request->query('x_'.$filter['key']);

            if (is_string($value) && $value !== '') {
                ($filter['apply'])($query, $value, $request);
            }
        }

        return $query;
    }

    /**
     * Listenin ek sütun, filtre ve eylem tanımları (ön yüz `extensions` prop'u).
     *
     * @return array{columns: list<array{key: string, title: string}>, filters: list<array{key: string, label: string, options: array<int, array{value: string, label: string}>, value: string}>, hasActions: bool}
     */
    public function listMeta(string $target, Request $request): array
    {
        $this->boot();
        $user = $request->user();

        return [
            'columns' => collect($this->visibleColumns($target, $user))
                ->map(fn (array $column): array => ['key' => $column['key'], 'title' => $column['title']])
                ->values()
                ->all(),
            'filters' => collect($this->visibleFilters($target, $user))
                ->map(fn (array $filter): array => [
                    'key' => $filter['key'],
                    'label' => $filter['label'],
                    'options' => array_values($filter['options'] instanceof Closure ? ($filter['options'])($request) : $filter['options']),
                    'value' => (string) $request->query('x_'.$filter['key'], ''),
                ])
                ->values()
                ->all(),
            'hasActions' => $this->visibleActions($target, $user) !== [],
        ];
    }

    /**
     * Liste satırlarının ek sütun değerleri ve eylemleri, kayıt kimliğine göre.
     *
     * @param  iterable<Model>  $rows
     * @param  (Closure(Model): ?Model)|null  $model  satırdan hedef modele (ör. müşteri üyesi → Account)
     * @return array<string, array{columns: array<string, mixed>, actions: list<array{key: string, label: string, href: string, icon: ?string}>}>
     */
    public function rowsFor(string $target, iterable $rows, ?Authorizable $user, ?Closure $model = null): array
    {
        $this->boot();
        $columns = $this->visibleColumns($target, $user);
        $actions = $this->visibleActions($target, $user);

        if ($columns === [] && $actions === []) {
            return [];
        }

        $result = [];
        $subjects = new EloquentCollection;

        foreach ($rows as $row) {
            $subject = $model === null ? $row : $model($row);

            if ($subject !== null) {
                $subjects->push($subject);
            }
        }

        foreach ($columns as $column) {
            if ($column['prefetch'] !== null && $subjects->isNotEmpty()) {
                ($column['prefetch'])($subjects);
            }
        }

        foreach ($rows as $row) {
            $subject = $model === null ? $row : $model($row);

            if ($subject === null) {
                continue;
            }

            $result[(string) $row->getKey()] = [
                'columns' => collect($columns)->mapWithKeys(fn (array $column): array => [$column['key'] => ($column['value'])($subject)])->all(),
                'actions' => collect($actions)
                    ->filter(fn (array $action): bool => $action['visible'] === null || (bool) ($action['visible'])($subject))
                    ->map(fn (array $action): array => [
                        'key' => $action['key'],
                        'label' => $action['label'],
                        'href' => route($action['route'], $subject),
                        'icon' => $action['icon'],
                    ])
                    ->values()
                    ->all(),
            ];
        }

        return $result;
    }

    /**
     * @return list<array{key: string, title: string, value: Closure, order: int, permission: ?string, prefetch: ?Closure}>
     */
    private function visibleColumns(string $target, ?Authorizable $user): array
    {
        return collect($this->columns[$target] ?? [])
            ->filter(fn (array $column): bool => $column['permission'] === null || $this->allowed($user, $column['permission']))
            ->sortBy('order')
            ->values()
            ->all();
    }

    /**
     * @return list<array{key: string, label: string, options: Closure|array<int, array{value: string, label: string}>, apply: Closure, permission: ?string}>
     */
    private function visibleFilters(string $target, ?Authorizable $user): array
    {
        return collect($this->filters[$target] ?? [])
            ->filter(fn (array $filter): bool => $filter['permission'] === null || $this->allowed($user, $filter['permission']))
            ->values()
            ->all();
    }

    /**
     * @return list<array{key: string, label: string, route: string, icon: ?string, order: int, visible: ?Closure}>
     */
    private function visibleActions(string $target, ?Authorizable $user): array
    {
        return collect($this->actions[$target] ?? [])
            ->filter(fn (array $action): bool => Route::has($action['route']) && $this->allowed($user, $action['route']))
            ->sortBy('order')
            ->values()
            ->all();
    }

    private function allowed(?Authorizable $user, string $permission): bool
    {
        return $user !== null && $user->can($permission);
    }

    private function target(string $target): string
    {
        if (! in_array($target, self::TARGETS, true)) {
            throw new InvalidArgumentException("Bilinmeyen uzantı hedefi: [{$target}]. Geçerli: ".implode(', ', self::TARGETS));
        }

        return $target;
    }

    private function boot(): void
    {
        if ($this->booted) {
            return;
        }

        $this->booted = true;
        hooks()->do(self::HOOK, $this);
    }
}
