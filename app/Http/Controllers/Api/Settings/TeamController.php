<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Settings;

use App\Enums\UserStatus;
use App\Enums\UserType;
use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Panel\Settings\Permissions\BulkAddPermissionsRequest;
use App\Http\Requests\Panel\Settings\Permissions\SavePermissionRequest;
use App\Http\Requests\Panel\Settings\Roles\AssignUserRoleRequest;
use App\Http\Requests\Panel\Settings\Roles\CreateRoleRequest;
use App\Http\Requests\Panel\Settings\Roles\UpdateRoleRequest;
use App\Http\Requests\Panel\Settings\User\ChangeUserEmailRequest;
use App\Http\Requests\Panel\Settings\User\CreateUserRequest;
use App\Http\Requests\Panel\Settings\User\UpdateUserStatusRequest;
use App\Http\Resources\Panel\Settings\Roles\RoleResource;
use App\Http\Resources\Panel\Settings\User\UserResource;
use App\Http\Resources\Panel\Tools\Activity\ActivityResource;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\Panel\Settings\Permissions\PermissionService;
use App\Services\Panel\Settings\Roles\RoleService;
use App\Services\Panel\Settings\User\UserService;
use App\Support\Permissions\UserHierarchy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * Kullanıcılar (panel kullanıcıları), görevler ve izinler. Hiyerarşi
 * kuralları (kendinden üst görevi yönetememe, Super Admin'in görünmemesi,
 * sistem görevlerinin adı) servislerde uygulanır; API de aynen uyar.
 */
class TeamController extends ApiController
{
    public function users(Request $request, UserService $service): JsonResponse
    {
        $filters = ['q' => $request->string('q')->toString()];

        return $this->paginated($service->paginate($filters), UserResource::class, $request, ['filters' => $filters]);
    }

    /** Kullanıcı formunun seçenekleri: durumlar ve atanabilir görevler. */
    public function userOptions(Request $request, RoleService $roles): JsonResponse
    {
        return $this->data([
            'statuses' => collect(UserStatus::cases())->map(fn (UserStatus $status): array => ['value' => $status->value, 'label' => $status->label()])->values()->all(),
            'roles' => $roles->assignableRolesFor($this->causer($request))->map(fn ($role): array => ['name' => $role->name])->values()->all(),
        ]);
    }

    /** Kullanıcı oluşturur; hoş geldin (parola belirleme) e-postası gider. */
    public function storeUser(CreateUserRequest $request, UserService $service): JsonResponse
    {
        $user = $service->create($request->validated(), $this->causer($request));

        return $this->done(__('Kullanıcı oluşturuldu ve hoş geldin e-postası gönderildi.'), UserResource::make($user)->resolve($request), 201);
    }

    public function showUser(Request $request, User $user, UserService $service, RoleService $roles): JsonResponse
    {
        $this->ensurePanelUser($user);

        $causer = $this->causer($request);

        return $this->data([
            ...UserResource::make($user)->resolve($request),
            'activities' => $this->collection(ActivityResource::class, $service->activities($user), $request),
            'manage_blocker' => UserHierarchy::manageBlocker($causer, $user),
            'assignable_roles' => $roles->assignableRolesFor($causer)->map(fn ($role): array => ['name' => $role->name])->values()->all(),
        ]);
    }

    public function updateUserRole(AssignUserRoleRequest $request, User $user, RoleService $roles): JsonResponse
    {
        $this->ensurePanelUser($user);

        $roles->assignToUser($user, $this->causer($request), (string) $request->validated('role'));

        return $this->done(__('Kullanıcı görevi güncellendi.'), UserResource::make($user->refresh())->resolve($request));
    }

    public function updateUserStatus(UpdateUserStatusRequest $request, User $user, UserService $service): JsonResponse
    {
        $this->ensurePanelUser($user);

        $service->updateStatus($user, $this->causer($request), UserStatus::from((string) $request->validated('status')));

        return $this->done(__('Kullanıcı durumu güncellendi.'), UserResource::make($user->refresh())->resolve($request));
    }

    public function verifyUserEmail(Request $request, User $user, UserService $service): JsonResponse
    {
        $this->ensurePanelUser($user);

        $service->verifyEmail($user, $this->causer($request));

        return $this->done(__('E-posta adresi onaylandı.'));
    }

    public function changeUserEmail(ChangeUserEmailRequest $request, User $user, UserService $service): JsonResponse
    {
        $this->ensurePanelUser($user);

        $service->requestEmailChange($user, $this->causer($request), (string) $request->validated('email'));

        return $this->done(__('E-posta değişikliği onay bağlantısı gönderildi.'));
    }

    public function roles(Request $request, RoleService $service): JsonResponse
    {
        $filters = ['q' => $request->string('q')->toString()];

        return $this->paginated($service->paginate($filters), RoleResource::class, $request, ['filters' => $filters]);
    }

    /** Görev formunun seçenekleri: gruplu izin listesi. */
    public function roleOptions(RoleService $service): JsonResponse
    {
        return $this->data(['permission_groups' => $service->permissionGroups()]);
    }

    public function storeRole(CreateRoleRequest $request, RoleService $service): JsonResponse
    {
        $role = $service->create([
            'name' => (string) $request->validated('name'),
            'permissions' => (array) $request->validated('permissions', []),
        ], $this->causer($request));

        return $this->done(__('Görev oluşturuldu.'), $this->role($role, $request), 201);
    }

    public function showRole(Request $request, Role $role, RoleService $service): JsonResponse
    {
        abort_if($role->name === UserHierarchy::SUPER_ADMIN, 404);

        return $this->data([
            ...$this->role($role, $request),
            'is_system' => $service->isSystemRole($role),
            'locked' => UserHierarchy::rolePermissionsBlocker($this->causer($request), $role),
        ]);
    }

    /** Görevi günceller: `permissions` (izin adları, tam liste) ve sistem görevi değilse `name`. */
    public function updateRole(UpdateRoleRequest $request, Role $role, RoleService $service): JsonResponse
    {
        abort_if($role->name === UserHierarchy::SUPER_ADMIN, 404);

        $data = ['permissions' => (array) $request->validated('permissions', [])];

        if ($request->has('name')) {
            $data['name'] = (string) $request->validated('name');
        }

        $role = $service->update($role, $data, $this->causer($request));

        return $this->done(__('Görev güncellendi.'), $this->role($role, $request));
    }

    public function destroyRole(Request $request, Role $role, RoleService $service): JsonResponse
    {
        abort_if($role->name === UserHierarchy::SUPER_ADMIN, 404);

        try {
            $service->delete($role, $this->causer($request));
        } catch (RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return $this->done(__('Görev silindi.'));
    }

    /** İzinler, gruplu. */
    public function permissions(PermissionService $service): JsonResponse
    {
        return $this->data($service->grouped());
    }

    /** Silinmiş (geri yüklenebilir) izinler. */
    public function deletedPermissions(PermissionService $service): JsonResponse
    {
        return $this->data($service->deletedGrouped());
    }

    public function storePermission(SavePermissionRequest $request, PermissionService $service): JsonResponse
    {
        $permission = $service->create($request->validated(), $this->causer($request));

        return $this->done(__('İzin eklendi.'), $this->permission($permission), 201);
    }

    public function updatePermission(SavePermissionRequest $request, Permission $permission, PermissionService $service): JsonResponse
    {
        $permission = $service->update($permission, $request->validated(), $this->causer($request));

        return $this->done(__('İzin güncellendi.'), $this->permission($permission));
    }

    public function destroyPermission(Request $request, Permission $permission, PermissionService $service): JsonResponse
    {
        $service->delete($permission, $this->causer($request));

        return $this->done(__('İzin silindi (geri yüklenebilir).'));
    }

    public function restorePermission(Request $request, string $permission, PermissionService $service): JsonResponse
    {
        $model = $service->restore(Permission::onlyTrashed()->where('uuid', $permission)->firstOrFail(), $this->causer($request));

        return $this->done(__('İzin geri yüklendi.'), $this->permission($model));
    }

    public function forceDeletePermission(Request $request, string $permission, PermissionService $service): JsonResponse
    {
        $service->forceDelete(Permission::onlyTrashed()->where('uuid', $permission)->firstOrFail(), $this->causer($request));

        return $this->done(__('İzin kalıcı olarak silindi.'));
    }

    /** Henüz izni olmayan panel rotaları ("Rotalardan Keşfet"). */
    public function discoverPermissions(PermissionService $service): JsonResponse
    {
        return $this->data($service->discoverableRoutes()->values()->all());
    }

    /** Keşfedilen rotaları izin olarak ekler (`names[]`). */
    public function bulkStorePermissions(BulkAddPermissionsRequest $request, PermissionService $service): JsonResponse
    {
        $count = $service->bulkCreate($request->validated('names'), $this->causer($request));

        return $this->done(__(':count izin eklendi.', ['count' => $count]), ['count' => $count], 201);
    }

    /**
     * @return array<string, mixed>
     */
    private function role(Role $role, Request $request): array
    {
        return RoleResource::make($role->loadCount('users')->load('permissions'))->resolve($request);
    }

    /**
     * @return array<string, mixed>
     */
    private function permission(Permission $permission): array
    {
        return [
            'uuid' => $permission->getKey(),
            'name' => $permission->name,
            'group' => $permission->group,
            'label' => $permission->label,
        ];
    }

    private function ensurePanelUser(User $user): void
    {
        abort_unless($user->user_type === UserType::Admin, 404);
    }
}
