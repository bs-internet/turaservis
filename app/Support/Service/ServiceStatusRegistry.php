<?php

declare(strict_types=1);

namespace App\Support\Service;

use App\Enums\ServiceStatusCode;
use App\Models\ServiceStatus;
use Illuminate\Container\Attributes\Singleton;
use Illuminate\Support\Facades\Schema;

/**
 * Servis durumlarının kaydı (genişletme noktası).
 *
 * Çekirdek kendi beş durumunu buraya yazar; modüller `service.statuses.register`
 * kancasına bağlanıp kendi durumlarını ekler (ör. teklif modülü "Onay bekliyor").
 * `order` durumun akıştaki yeridir: çekirdeğinkiler 10 / 20 / 30 / 40 (iptal 90);
 * modül araya girmek için ara değer verir (ör. 15).
 *
 * Veritabanındaki `service_statuses` satırları buradan türetilir ({@see sync()}):
 * eksik kod eklenir, var olanın adı / rengi **ezilmez** (işletme düzenlemiş
 * olabilir). Modül kapatılınca durumu kaydı kalır; o durumdaki kayıtlar
 * görünmeye devam eder.
 *
 * İşletme de Servis Durumları ekranından ara durum ekler (`source = custom`,
 * ör. "Parça bekliyor"); bunlar İşlemde ile Hazır arasında durur ve modül
 * durumları gibi işleme alınmış kayıtta seçilir.
 *
 * Kullanım (modül provider'ının register() metodunda):
 *
 *     hooks()->action('service.statuses.register', function (ServiceStatusRegistry $statuses) {
 *         $statuses->add('awaiting_approval', 'Onay bekliyor', color: 'violet', order: 15, source: 'teklif');
 *     });
 */
#[Singleton]
final class ServiceStatusRegistry
{
    /** İşletmenin Servis Durumları ekranından eklediği ara durumların kaynağı. */
    public const CUSTOM = 'custom';

    /** Ara durumların akıştaki yeri: İşlemde (20) ile Hazır (30) arası. */
    public const CUSTOM_ORDER_MIN = 21;

    public const CUSTOM_ORDER_MAX = 29;

    private bool $registered = false;

    /** @var array<string, array{code: string, name: string, color: string, order: int, source: ?string, manual: bool}> */
    private array $statuses = [];

    /**
     * @param  bool  $manual  false: durum elle seçilen durumlar arasında sunulmaz; modül
     *                        kendi adımıyla girer (ör. "Onay bekliyor" yalnız teklif gönderilince).
     */
    public function add(string $code, string $name, string $color = 'slate', int $order = 100, ?string $source = null, bool $manual = true): self
    {
        $this->statuses[$code] = [
            'code' => $code,
            'name' => $name,
            'color' => $color,
            'order' => $order,
            'source' => $source,
            'manual' => $manual,
        ];

        return $this;
    }

    /** Durum elle seçilebilir mi (bilinmeyen kod: hayır). */
    public function manual(string $code): bool
    {
        $this->register();

        return $this->statuses[$code]['manual'] ?? false;
    }

    /**
     * Bildirilen durumlar, akış sırasıyla.
     *
     * @return list<array{code: string, name: string, color: string, order: int, source: ?string, manual: bool}>
     */
    public function all(): array
    {
        $this->register();

        $statuses = array_values($this->statuses);
        usort($statuses, fn (array $a, array $b): int => $a['order'] <=> $b['order']);

        return $statuses;
    }

    public function has(string $code): bool
    {
        $this->register();

        return isset($this->statuses[$code]);
    }

    public function order(string $code): ?int
    {
        $this->register();

        return $this->statuses[$code]['order'] ?? null;
    }

    /**
     * Veritabanını bildirilen durumlarla eşitler: eksik satırı ekler, sıra
     * numarasını günceller; ad ve renk işletmenindir, ezilmez.
     */
    public function sync(): void
    {
        if (! Schema::hasTable('service_statuses')) {
            return;
        }

        foreach ($this->all() as $status) {
            $row = ServiceStatus::query()->firstOrNew(['code' => $status['code']]);

            if (! $row->exists) {
                $row->fill([
                    'name' => $status['name'],
                    'color' => $status['color'],
                    'source' => $status['source'],
                ]);
            }

            $row->sort_order = $status['order'];
            $row->save();
        }
    }

    private function register(): void
    {
        if ($this->registered) {
            return;
        }

        $this->registered = true;

        foreach ([
            ServiceStatusCode::Open,
            ServiceStatusCode::InProgress,
            ServiceStatusCode::Ready,
            ServiceStatusCode::Delivered,
            ServiceStatusCode::Cancelled,
        ] as $i => $code) {
            $this->add($code->value, $code->label(), $code->color(), $code === ServiceStatusCode::Cancelled ? 90 : ($i + 1) * 10);
        }

        hooks()->do('service.statuses.register', $this);

        if (Schema::hasTable('service_statuses')) {
            ServiceStatus::query()
                ->where('source', self::CUSTOM)
                ->get(['code', 'name', 'color', 'sort_order'])
                ->each(fn (ServiceStatus $status) => $this->add($status->code, $status->name, $status->color, $status->sort_order, self::CUSTOM));
        }
    }
}
