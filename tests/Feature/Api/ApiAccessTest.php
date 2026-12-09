<?php

declare(strict_types=1);

use App\Enums\UserStatus;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\Api\ApiPermission;
use Spatie\Permission\PermissionRegistrar;

/*
 * API erişimi: yalnız anahtarla; panel kullanıcısı; okuma anahtarı yazamaz;
 * izinler panelle aynı (api.{x} → panel.{x}); süresi dolan / pasif kullanıcının
 * anahtarı çalışmaz; hatalar her zaman JSON.
 */

function apiToken(User $user, bool $write = true, ?DateTimeInterface $expires = null): string
{
    return $user->createToken('test', $write ? ['read', 'write'] : ['read'], $expires)->plainTextToken;
}

function apiStaffWith(array $permissions): User
{
    $role = Role::query()->create(['name' => 'Teknisyen', 'guard_name' => 'web']);

    foreach ($permissions as $permission) {
        Permission::findOrCreate($permission, 'web');
    }

    $role->givePermissionTo($permissions);
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    $user = User::factory()->create(['user_type' => 'admin']);
    $user->assignRole($role);

    return $user;
}

test('requests without a key get a JSON 401', function () {
    $this->get('/api/v1/me')->assertUnauthorized()->assertJsonStructure(['message']);
    $this->getJson('/api/v1/service')->assertUnauthorized();
});

test('a valid key returns its owner, permissions and abilities', function () {
    $admin = User::factory()->admin()->create();

    $this->withToken(apiToken($admin, write: false))
        ->getJson('/api/v1/me')
        ->assertOk()
        ->assertJsonPath('data.id', $admin->id)
        ->assertJsonPath('data.permissions', ['*'])
        ->assertJsonPath('data.token.abilities', ['read']);
});

test('member (customer) keys are refused', function () {
    $member = User::factory()->member()->create();

    $this->withToken(apiToken($member))->getJson('/api/v1/me')->assertForbidden();
});

test('a read-only key cannot change anything', function () {
    $admin = User::factory()->admin()->create();
    $token = apiToken($admin, write: false);

    $this->withToken($token)->getJson('/api/v1/equipment/brands')->assertOk();
    $this->withToken($token)
        ->postJson('/api/v1/equipment/brands', ['name' => 'Arçelik', 'status' => 'active'])
        ->assertForbidden()
        ->assertJsonPath('message', 'Bu API anahtarı yalnız okuma içindir.');
});

test('API routes require the matching panel permission', function () {
    $user = apiStaffWith(['panel.service.index']);
    $token = apiToken($user);

    $this->withToken($token)->getJson('/api/v1/service')->assertOk();
    $this->withToken($token)->getJson('/api/v1/members')->assertForbidden();
    // Kişisel uç noktalar izin istemez.
    $this->withToken($token)->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.permissions', ['panel.service.index']);
    $this->withToken($token)->getJson('/api/v1/profile')->assertOk();
});

test('expired keys and passive users are refused', function () {
    $admin = User::factory()->admin()->create();

    $this->withToken(apiToken($admin, expires: now()->subMinute()))->getJson('/api/v1/me')->assertUnauthorized();

    $token = apiToken($admin);
    $admin->update(['status' => UserStatus::Passive]);

    $this->withToken($token)->getJson('/api/v1/me')->assertForbidden();
});

test('the API can be switched off', function () {
    config(['turaservis.api_enabled' => false]);
    $admin = User::factory()->admin()->create();

    $this->withToken(apiToken($admin))->getJson('/api/v1/me')->assertNotFound();
});

test('validation errors and business rule violations come back as JSON 422', function () {
    $admin = User::factory()->admin()->create();
    $token = apiToken($admin);

    $this->withToken($token)
        ->postJson('/api/v1/equipment/brands', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'status']);

    $this->withToken($token)->getJson('/api/v1/service/00000000-0000-0000-0000-000000000000')->assertNotFound();
});

test('every API route maps to an existing panel permission', function () {
    $routes = collect(app('router')->getRoutes()->getRoutes())
        ->map(fn ($route) => $route->getName())
        ->filter(fn (?string $name) => $name !== null && str_starts_with($name, 'api.'));

    expect($routes)->not->toBeEmpty();

    foreach ($routes as $name) {
        $permission = ApiPermission::for($name);

        if ($permission !== null) {
            expect(app('router')->getRoutes()->hasNamedRoute($permission))->toBeTrue("{$name} → {$permission} panelde yok");
        }
    }
});

test('API-first: every panel operation has an API route, except the panel-only ones', function () {
    // Bilinçli olarak yalnız panelde: Inertia sekme / giriş / düzenleme sayfaları (veri
    // `show` ve `options` uç noktalarında), e-postadaki imzalı bağlantılar, sistem
    // güncellemesi, modüller, yedekleme ve kişisel hesap güvenliği.
    $panelOnly = [
        'panel.service.charges', 'panel.service.payments', 'panel.service.notes',
        'panel.equipment.edit', 'panel.members.edit',
        'panel.equipment.quick.brand', 'panel.equipment.quick.category',
        'panel.tools.overview', 'panel.tools.definitions.overview', 'panel.tools.cache',
        'panel.settings.general.overview', 'panel.settings.service.overview',
        'panel.system.update',
        'panel.settings.general.backup.edit', 'panel.settings.general.backup.update',
        'panel.settings.extensions.index', 'panel.settings.extensions.update',
        'panel.profile.email.update', 'panel.profile.security', 'panel.profile.password.update',
        'panel.profile.sessions', 'panel.profile.sessions.destroy',
        'panel.profile.api-tokens', 'panel.profile.api-tokens.store', 'panel.profile.api-tokens.destroy',
        'panel.profile.appearance.edit', 'panel.profile.appearance.update',
    ];

    // E-postadaki imzalı bağlantılar (`signed`) her zaman yalnız panelde (modüllerinkiler de).
    $names = collect(app('router')->getRoutes()->getRoutes())
        ->reject(fn ($route) => in_array('signed', $route->gatherMiddleware(), true))
        ->map(fn ($route) => $route->getName())
        ->filter();
    $api = $names->filter(fn (string $name) => str_starts_with($name, 'api.'))->map(fn (string $name) => 'panel.'.substr($name, 4));

    // Düzenleme sayfaları (`….edit`) her zaman yalnız panelde: veri `show` ucunda
    // (modüllerinkiler de).
    $missing = $names->filter(fn (string $name) => str_starts_with($name, 'panel.') && ! str_ends_with($name, '.edit'))
        ->diff($api)
        ->diff($panelOnly)
        ->values()
        ->all();

    expect($missing)->toBe([]);
});
