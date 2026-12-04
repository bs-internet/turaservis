<?php

declare(strict_types=1);

namespace App\Support\Install;

use App\Models\Role;
use App\Support\Permissions\OwnerRole;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Sistem kurulmuş mu? Kurulum bitince `.env`'e `TURASERVIS_INSTALLED=true`
 * yazılır (`turaservis.installed`); kurulu sistemde kurulum rotaları hiç
 * yüklenmez.
 *
 * Değer `.env`'de yoksa (sihirbazdan önce kurulmuş sistem, `migrate --seed`
 * ile kurulan geliştirme ortamı) veritabanında Sahip ya da Super Admin rolünde
 * bir kullanıcı varsa kurulu sayılır
 * ve değer `.env`'e yazılır — bu kontrol yalnız değer yokken yapılır (bkz. detect()).
 */
final class InstallState
{
    public const ENV_KEY = 'TURASERVIS_INSTALLED';

    private ?bool $installed = null;

    public function __construct(private readonly EnvironmentFile $env) {}

    public function installed(): bool
    {
        if ($this->installed !== null) {
            return $this->installed;
        }

        $value = config('turaservis.installed');

        if (is_bool($value)) {
            return $this->installed = $value;
        }

        return $this->installed = $this->detect();
    }

    /**
     * `.env` bayrağı yokken karar. Kurulumu kilitleyen asıl bilgi bayraktır; bu
     * yol yalnız bayrak yazılmadan önce kurulmuş ya da `.env`'i elle değiştirilmiş
     * sistem içindir.
     *
     * - Sahip ya da Super Admin rolünde kullanıcı varsa kurulu: bayrak yazılır.
     * - Veritabanına ulaşılamıyorsa canlı ortam (APP_ENV=production) kurulu
     *   sayılır: geçici bir veritabanı kesintisi sihirbazı herkese açıp `.env`'e
     *   başka bir veritabanı yazdırmaya izin vermemeli. Sihirbaz yalnız henüz
     *   canlıya alınmamış (APP_ENV ≠ production) sistemde açılır; kurulum bitince
     *   APP_ENV=production yazılır.
     */
    private function detect(): bool
    {
        if ((string) config('app.key') === '') {
            return false;
        }

        $superAdmin = $this->superAdminState();

        if ($superAdmin === true) {
            $this->markInstalled();

            return true;
        }

        if ($superAdmin === null) {
            return app()->isProduction();
        }

        return false;
    }

    public function markInstalled(): void
    {
        try {
            $this->env->set([self::ENV_KEY => true]);
        } catch (Throwable) {
            // .env yazılamıyorsa bu istek için kurulu sayılır; sonraki istekte yeniden algılanır.
        }

        config(['turaservis.installed' => true]);
        $this->installed = true;
    }

    /**
     * Sahip / Super Admin rolünde kullanıcı var mı: true / false; veritabanına
     * ulaşılamıyorsa null (bilinmiyor).
     * Yalnız "kullanıcı var" yetmez: yarıda kalan kurulum (örnek veriler yüklenmiş,
     * yönetici henüz oluşmamış) kurulu sayılır ve sihirbaz kapanırdı.
     */
    private function superAdminState(): ?bool
    {
        try {
            $roles = (string) config('permission.table_names.roles', 'roles');
            $pivot = (string) config('permission.table_names.model_has_roles', 'model_has_roles');

            if (! Schema::hasTable($roles) || ! Schema::hasTable($pivot)) {
                return false;
            }

            $roleKey = (new Role)->getKeyName();
            $roleIds = DB::table($roles)->whereIn('name', [OwnerRole::NAME, 'Super Admin'])->pluck($roleKey)->all();

            return $roleIds !== []
                && DB::table($pivot)->whereIn(config('permission.column_names.role_pivot_key') ?? 'role_id', $roleIds)->exists();
        } catch (Throwable) {
            return null;
        }
    }
}
