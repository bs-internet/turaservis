<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Role;
use App\Support\Permissions\OwnerRole;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    /**
     * Yetki sistemi UI-merkezli: izinler "Yetkiler" ekranından (manuel veya
     * "Rotalardan keşfet" butonu ile) eklenip görevlere atanır. Seeder yalnızca
     * iki sistem görevini hazır eder:
     *
     * - Super Admin: Gate::before ile TÜM yetkilere otomatik sahip; izin
     *   listesine eklenmez.
     * - Admin: boş başlar; ihtiyaç oldukça Super Admin bu role izin atar.
     * - Sahip: işletme sahibi; bütün panel yetkileri gerçek izin satırı olarak
     *   (OwnerRole::sync).
     */
    public function run(): void
    {
        Role::query()->firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
        Role::query()->firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);

        // Yetkileri DatabaseSeeder (demo) ya da turaservis:permissions doldurur.
        Role::query()->firstOrCreate(['name' => OwnerRole::NAME, 'guard_name' => 'web']);

        app()['cache']->forget(config('permission.cache.key'));
    }
}
