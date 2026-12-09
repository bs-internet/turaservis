<?php

declare(strict_types=1);

use App\Mcp\ApiTool;
use App\Mcp\ToolCatalog;
use App\Models\EquipmentBrand;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\Turaservis;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Spatie\Permission\PermissionRegistrar;

/*
 * MCP sunucusu (/mcp): her araç bir API uç noktası; araçlar izne ve anahtarın
 * yeteneğine göre listelenir; çağrı API'ye iç istek olarak gider (aynı
 * doğrulama, aynı iş kuralları).
 */

beforeEach(function () {
    Notification::fake();
});

function mcp(string $token, string $method, array $params = [], int $id = 1): TestResponse
{
    // Testte uygulama istekler arasında yaşar: önceki anahtarın kullanıcısı unutulur.
    app('auth')->forgetGuards();

    return test()->withToken($token)->postJson('/mcp', [
        'jsonrpc' => '2.0',
        'id' => $id,
        'method' => $method,
        'params' => $params,
    ]);
}

function mcpTools(string $token): array
{
    return collect(mcp($token, 'tools/list', ['per_page' => 500])->assertOk()->json('result.tools'))->pluck('name')->all();
}

test('the MCP endpoint needs a key', function () {
    $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'])->assertUnauthorized();
});

test('initialize describes the server', function () {
    $token = User::factory()->admin()->create()->createToken('mcp', ['read'])->plainTextToken;

    mcp($token, 'initialize', [
        'protocolVersion' => '2025-06-18',
        'capabilities' => (object) [],
        'clientInfo' => ['name' => 'test', 'version' => '1.0'],
    ])->assertOk()
        ->assertJsonPath('result.serverInfo.version', Turaservis::VERSION)
        ->assertJsonPath('result.capabilities.tools.listChanged', false);
});

test('every API operation has an MCP tool, except file upload / download', function () {
    $tools = app(ToolCatalog::class)->tools();
    $toolRoutes = collect($tools)->map(fn (ApiTool $tool) => $tool->route);

    expect(collect($tools)->map(fn (ApiTool $tool) => $tool->name())->duplicates())->toBeEmpty();

    $apiRoutes = collect(app('router')->getRoutes()->getRoutes())
        ->map(fn ($route) => $route->getName())
        ->filter(fn (?string $name) => $name !== null && str_starts_with($name, 'api.'))
        ->values();

    $missing = $apiRoutes->diff($toolRoutes)->diff(ToolCatalog::EXCLUDED_ROUTES)->values()->all();
    expect($missing)->toBe([]);

    // Her araç var olan bir API rotasını gösterir; şeması kurulabilir.
    foreach ($tools as $tool) {
        expect($apiRoutes->contains($tool->route))->toBeTrue("{$tool->name()} → {$tool->route}")
            ->and($tool->toArray()['inputSchema']['type'])->toBe('object');
    }
});

test('tools are listed by permission and key ability', function () {
    $admin = User::factory()->admin()->create();
    $all = count(app(ToolCatalog::class)->tools());

    expect(mcpTools($admin->createToken('w', ['read', 'write'])->plainTextToken))->toHaveCount($all);

    $readOnly = mcpTools($admin->createToken('r', ['read'])->plainTextToken);
    expect($readOnly)->toContain('list_service_records', 'get_service_record')
        ->not->toContain('create_service_record', 'deliver_service');

    $role = Role::query()->create(['name' => 'Teknisyen', 'guard_name' => 'web']);
    Permission::findOrCreate('panel.service.index', 'web');
    $role->givePermissionTo('panel.service.index');
    app(PermissionRegistrar::class)->forgetCachedPermissions();
    $tech = User::factory()->create(['user_type' => 'admin']);
    $tech->assignRole($role);

    $limited = mcpTools($tech->createToken('t', ['read', 'write'])->plainTextToken);
    expect($limited)->toContain('whoami', 'search', 'list_service_records')
        ->not->toContain('get_service_record', 'list_customers', 'create_user');
});

test('a tool call goes through the API with the same validation and rules', function () {
    $admin = User::factory()->admin()->create();
    $token = $admin->createToken('w', ['read', 'write'])->plainTextToken;

    $result = mcp($token, 'tools/call', ['name' => 'create_equipment_brand', 'arguments' => ['name' => 'Vestel', 'status' => 'active']])
        ->assertOk()
        ->json('result');

    expect($result['isError'])->toBeFalse()
        ->and(EquipmentBrand::query()->where('name', 'Vestel')->exists())->toBeTrue();

    // Doğrulama hatası aracın hatası olarak döner.
    $error = mcp($token, 'tools/call', ['name' => 'create_equipment_brand', 'arguments' => ['name' => 'Vestel', 'status' => 'active']], 2)
        ->assertOk()
        ->json('result');

    expect($error['isError'])->toBeTrue()
        ->and($error['content'][0]['text'])->toContain('[422]');

    // Yol parametreli okuma aracı.
    $brand = EquipmentBrand::query()->where('name', 'Vestel')->sole();
    $update = mcp($token, 'tools/call', ['name' => 'update_equipment_brand', 'arguments' => ['brand' => $brand->id, 'name' => 'Vestel TR', 'status' => 'active']], 3)
        ->assertOk()
        ->json('result');

    expect($update['isError'])->toBeFalse()
        ->and($brand->refresh()->name)->toBe('Vestel TR');

    $whoami = mcp($token, 'tools/call', ['name' => 'whoami', 'arguments' => (object) []], 4)->assertOk()->json('result');
    expect($whoami['content'][0]['text'])->toContain($admin->id);
});

test('a read-only key cannot call a writing tool', function () {
    $admin = User::factory()->admin()->create();
    $token = $admin->createToken('r', ['read'])->plainTextToken;

    // Araç bu anahtara listelenmez; çağrılırsa bulunamaz.
    $response = mcp($token, 'tools/call', ['name' => 'create_equipment_brand', 'arguments' => ['name' => 'Bosch', 'status' => 'active']]);

    expect($response->json('error.message'))->toBeString()
        ->and(EquipmentBrand::query()->where('name', 'Bosch')->exists())->toBeFalse();
});
