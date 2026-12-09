<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\Status;
use App\Models\Accessory;
use App\Models\Country;
use App\Models\Currency;
use App\Models\Language;
use App\Models\Tax;
use App\Services\System\UpdateService;
use App\Support\Service\Accessories;
use App\Support\Service\ServiceStatusRegistry;
use Illuminate\Database\Seeder;

/**
 * Temel veriler: her kurulumda (sihirbaz, geliştirme, testler) yüklenir.
 * Diller, para birimleri, Türkiye il/ilçe, vergi oranları, ayarlar, sistem
 * görevleri ve servis durumları. Kullanıcı ya da örnek kayıt oluşturmaz.
 */
class CoreDataSeeder extends Seeder
{
    public function run(): void
    {
        Language::query()->updateOrCreate(
            ['code' => 'tr'],
            [
                'name' => 'Turkish',
                'native_name' => 'Türkçe',
                'status' => Status::Active,
                'sort_order' => 1,
            ],
        );

        Language::query()->updateOrCreate(
            ['code' => 'en'],
            [
                'name' => 'English',
                'native_name' => 'English',
                'status' => Status::Active,
                'sort_order' => 2,
            ],
        );

        Currency::query()->updateOrCreate(
            ['code' => 'TRY'],
            [
                'name' => 'Türk Lirası',
                'symbol' => '₺',
                'decimal_places' => 2,
                'thousands_separator' => '.',
                'decimal_separator' => ',',
                'status' => Status::Active,
                'sort_order' => 1,
            ],
        );

        Currency::query()->updateOrCreate(
            ['code' => 'USD'],
            [
                'name' => 'Amerikan Doları',
                'symbol' => '$',
                'decimal_places' => 2,
                'thousands_separator' => ',',
                'decimal_separator' => '.',
                'status' => Status::Active,
                'sort_order' => 2,
            ],
        );

        Country::query()->updateOrCreate(
            ['code' => 'TR'],
            [
                'name' => 'Türkiye',
                'status' => Status::Active,
                'sort_order' => 1,
            ],
        );

        $this->call(TurkiyeLocationsSeeder::class);

        Tax::query()->updateOrCreate(
            ['name' => 'KDV %20'],
            [
                'rate' => 20,
                'status' => Status::Active,
                'sort_order' => 1,
            ],
        );

        Tax::query()->updateOrCreate(
            ['name' => 'KDV %10'],
            [
                'rate' => 10,
                'status' => Status::Active,
                'sort_order' => 2,
            ],
        );

        $this->call(SettingsSeeder::class);

        // Sık kullanılan aksesuarlar (Cihazlar → Aksesuarlar; servis kaydında öneri).
        foreach (Accessories::DEFAULTS as $order => $name) {
            Accessory::query()->firstOrCreate(['name' => $name], ['status' => Status::Active, 'sort_order' => $order]);
        }

        $this->call(RolePermissionSeeder::class);

        // Servis durumları (çekirdek + açık modüller).
        app(ServiceStatusRegistry::class)->sync();

        // Kurulan kod sürümü: sonraki güncellemelerde "güncelleme bekliyor" denetimi buna göre.
        app(UpdateService::class)->markCurrent();
    }
}
