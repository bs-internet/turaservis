<?php

declare(strict_types=1);

namespace App\Support\Permissions;

use App\Models\Permission;
use App\Models\Role;
use App\Services\Panel\Settings\Permissions\PermissionService;
use Spatie\Permission\PermissionRegistrar;

/**
 * "Sahip" görevi: işletme sahibinin görevi. Super Admin değildir; çekirdeğin ve
 * kurulu modüllerin bütün panel yetkilerini **gerçek izin satırı** olarak
 * taşır. Böylece Ekip modülü geldiğinde aynı yetki modeli değişmeden sürer
 * (Super Admin'in Gate::before kısa devresine dayanılmaz).
 *
 * Senkron: kurulumda, `turaservis:permissions` ile, modül kurulunca ve çekirdek
 * güncellenince çalışır. Eksik yetki satırlarını açar ve hepsini Sahip'e verir.
 */
final class OwnerRole
{
    public const NAME = 'Sahip';

    /**
     * @return array{created: int, granted: int}
     */
    public static function sync(): array
    {
        $created = app(PermissionService::class)->createDiscovered();

        /** @var Role $role */
        $role = Role::query()->firstOrCreate(['name' => self::NAME, 'guard_name' => 'web']);

        $permissions = Permission::query()->where('name', 'like', 'panel.%')->get();
        $role->syncPermissions($permissions);

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return ['created' => $created, 'granted' => $permissions->count()];
    }
}
