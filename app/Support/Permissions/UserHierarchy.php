<?php

declare(strict_types=1);

namespace App\Support\Permissions;

use App\Exceptions\UserGuardException;
use App\Models\Role;
use App\Models\User;

/**
 * Panel kullanıcıları arasındaki koruma kuralları. Yetki (route_permission)
 * "bu ekrana girebilir mi"yi söyler; burası "bu kişiye dokunabilir mi"yi:
 *
 * - Kimse kendi görevini ya da durumunu değiştiremez (kendini kilitleme / yükseltme).
 * - Super Admin'e yalnız Super Admin dokunabilir.
 * - İşletme sahibine (Sahip) yalnız Super Admin ya da başka bir Sahip dokunabilir.
 * - Sahip ve Super Admin görevlerinin yetkileri arayüzden düzenlenmez (Sahip'inkiler
 *   OwnerRole::sync ile yönetilir, Super Admin Gate::before ile her şeyi geçer).
 * - Sahip ya da Super Admin olmayan kullanıcı, kendi rolünün yetkilerini düzenleyemez.
 */
final class UserHierarchy
{
    public const SUPER_ADMIN = 'Super Admin';

    public static function manageBlocker(User $causer, User $target): ?string
    {
        if ($causer->is($target)) {
            return __('Kendi görevinizi ya da durumunuzu değiştiremezsiniz.');
        }

        if ($target->hasRole(self::SUPER_ADMIN) && ! $causer->hasRole(self::SUPER_ADMIN)) {
            return __('Bu kullanıcı teknik destek hesabıdır; yalnız Super Admin değiştirebilir.');
        }

        if ($target->hasRole(OwnerRole::NAME) && ! $causer->hasAnyRole([self::SUPER_ADMIN, OwnerRole::NAME])) {
            return __('İşletme sahibinin görevini ve durumunu yalnız işletme sahibi değiştirebilir.');
        }

        return null;
    }

    public static function ensureCanManage(User $causer, User $target): void
    {
        $blocker = self::manageBlocker($causer, $target);

        if ($blocker !== null) {
            throw new UserGuardException($blocker);
        }
    }

    public static function rolePermissionsBlocker(User $causer, Role $role): ?string
    {
        if ($role->name === OwnerRole::NAME) {
            return __('İşletme sahibi görevi her zaman bütün yetkilere sahiptir; yetkileri sistem tarafından yönetilir.');
        }

        if ($role->name === self::SUPER_ADMIN) {
            return __('Super Admin görevi her yetkiye sahiptir; yetkileri düzenlenmez.');
        }

        if (! $causer->hasAnyRole([self::SUPER_ADMIN, OwnerRole::NAME]) && $causer->hasRole($role->name)) {
            return __('Kendi görevinizin yetkilerini değiştiremezsiniz.');
        }

        return null;
    }

    public static function ensureCanEditRolePermissions(User $causer, Role $role): void
    {
        $blocker = self::rolePermissionsBlocker($causer, $role);

        if ($blocker !== null) {
            throw new UserGuardException($blocker);
        }
    }
}
