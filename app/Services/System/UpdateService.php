<?php

declare(strict_types=1);

namespace App\Services\System;

use App\Models\Setting;
use App\Services\Panel\Settings\Modules\ModuleService;
use App\Support\Permissions\OwnerRole;
use App\Support\Turaservis;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use RuntimeException;

/**
 * Güncelleme sonrası adımlar: yeni dosyalar yüklendikten / `git pull` ve
 * `composer install` yapıldıktan sonra veritabanını ve eklentilerin kurulum
 * adımlarını kodla aynı sürüme getirir. `turaservis:update` komutu ve panelin
 * "Sistem güncellemesi bekliyor" uyarısı (Super Admin) bu servisi kullanır.
 *
 * Adımlar: (isteğe bağlı) veritabanı yedeği → migrate → kurulum adımı
 * bekleyen eklentiler için `turaservis:install` → önbellek temizliği → kuyruk
 * işleyicisine yeniden başlama sinyali → kurulu sürüm kaydı.
 */
final class UpdateService
{
    /** Kodun hangi sürümüne göre güncellendiği (ayarlar tablosu). */
    public const VERSION_SETTING = 'installed_version';

    private const PENDING_CACHE = 'turaservis.update.pending';

    public function __construct(private readonly ModuleService $modules) {}

    /** Kurulu sürüm kodla aynı değilse ya da bir eklentinin kurulum adımı bekliyorsa. */
    public function pending(): bool
    {
        return Cache::remember(self::PENDING_CACHE, 300, fn (): bool => $this->installedVersion() !== Turaservis::VERSION
            || $this->pendingModules() !== []);
    }

    public function installedVersion(): ?string
    {
        $version = Setting::get(self::VERSION_SETTING);

        return $version === null || $version === '' ? null : $version;
    }

    /** Kurulumdan sonra (sihirbaz) kod sürümünü kaydeder. */
    public function markCurrent(): void
    {
        Setting::query()->updateOrCreate(
            ['key' => self::VERSION_SETTING],
            ['value' => Turaservis::VERSION, 'group' => 'general'],
        );

        Cache::forget(self::PENDING_CACHE);
    }

    /**
     * Kurulum adımı çalışmamış (composer ile eklenmiş) ya da yeni sürümü gelmiş, açık eklentiler.
     *
     * @return list<string> eklenti anahtarları
     */
    public function pendingModules(): array
    {
        $pending = array_values(array_filter($this->modules->installed(), fn (array $module): bool => $module['enabled'] && $module['setup'] !== 'done'));

        // İhtiyaç duyulan eklenti önce kurulur (turaservis:install, gerektirdiği eklenti kurulmadan çalışmaz).
        $ordered = [];
        while ($pending !== []) {
            $waiting = array_column($pending, 'name');
            $ready = array_filter($pending, fn (array $module): bool => array_intersect($module['requires'], $waiting) === []) ?: [$pending[0]];

            foreach ($ready as $index => $module) {
                $ordered[] = $module['key'];
                unset($pending[$index]);
            }
            $pending = array_values($pending);
        }

        return $ordered;
    }

    /**
     * Güncelleme adımlarını çalıştırır; her adım `$report` ile bildirilir.
     *
     * @param  callable(string): void  $report
     * @return list<string> yapılan adımların özetleri
     */
    public function run(callable $report, bool $backup = true): array
    {
        @set_time_limit(0);

        // Panel ve konsoldan aynı anda iki güncelleme çalışmasın (migrate / eklenti kurulumu iki kez).
        // Dosya kilidi: adımlardaki önbellek temizliği (optimize:clear) önbellek kilidini silerdi;
        // süreç ölürse işletim sistemi kilidi kendisi bırakır.
        $lock = fopen(storage_path('framework/turaservis-update.lock'), 'c');

        if ($lock === false || ! flock($lock, LOCK_EX | LOCK_NB)) {
            if ($lock !== false) {
                fclose($lock);
            }

            throw new RuntimeException(__('Güncelleme zaten sürüyor; lütfen bekleyin.'));
        }

        try {
            return $this->runSteps($report, $backup);
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    /**
     * @param  callable(string): void  $report
     * @return list<string>
     */
    private function runSteps(callable $report, bool $backup): array
    {
        $done = [];
        $step = function (string $message) use ($report, &$done): void {
            $done[] = $message;
            $report($message);
        };

        if ($backup) {
            $file = $this->backupDatabase();
            $step($file !== null
                ? __('Veritabanı yedeği alındı: :file', ['file' => $file])
                : __('Veritabanı yedeği alınamadı (mysqldump bulunamadı); yedeği kendiniz alın.'));
        }

        Artisan::call('migrate', ['--force' => true]);
        $step(__('Veritabanı güncellendi.'));

        foreach ($this->pendingModules() as $key) {
            Artisan::call('turaservis:install', ['module' => $key]);
            $step(__(':module eklentisinin kurulum adımı çalıştırıldı.', ['module' => $key]));
        }

        // Yeni çekirdek rotalarının yetkileri açılır ve Sahip görevine verilir.
        $owner = OwnerRole::sync();
        $step(__('Yetkiler güncellendi (Sahip: :count).', ['count' => $owner['granted']]));

        Artisan::call('optimize:clear');
        $step(__('Önbellekler temizlendi.'));

        Artisan::call('queue:restart');
        $step(__('Kuyruk işleyicisine yeniden başlama sinyali gönderildi.'));

        $this->markCurrent();
        $step(__('Sistem :version sürümüne güncellendi.', ['version' => Turaservis::VERSION]));

        return $done;
    }

    /**
     * Güncelleme öncesi veritabanı yedeği (BackupService). Araç yoksa ya da
     * başarısızsa null (güncelleme durmaz; kullanıcı uyarılır).
     */
    public function backupDatabase(): ?string
    {
        return app(BackupService::class)->database();
    }
}
