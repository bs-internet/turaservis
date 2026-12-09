<?php

declare(strict_types=1);

use App\Support\CustomFields\CustomFieldRegistry;
use App\Support\Hooks\HookManager;
use App\Support\Integrations\IntegrationRegistry;
use App\Support\Modules\ModuleDiscovery;
use App\Support\Registry\ExtensionRegistry;
use App\Support\Registry\MenuRegistry;
use App\Support\Registry\PermissionRegistry;
use App\Support\Registry\SearchRegistry;
use App\Support\Service\ServiceStatusRegistry;
use Illuminate\Container\Container;

/*
 * Laravel modül (paket) provider'larını bootstrap/providers.php'den önce kaydeder.
 * Bir modül register()'da hooks() çağırdığında hiçbir bağlama yapılmamış olur:
 * hook yöneticisi ve registry'ler yine de tek nesne olmalı, yoksa modülün
 * kancaları kaybolur.
 */
test('hooks and registries are shared before any provider binds them', function (string $class) {
    $container = new Container;

    expect($container->make($class))->toBe($container->make($class));
})->with([
    HookManager::class,
    MenuRegistry::class,
    PermissionRegistry::class,
    ModuleDiscovery::class,
    ServiceStatusRegistry::class,
    CustomFieldRegistry::class,
    ExtensionRegistry::class,
    IntegrationRegistry::class,
    SearchRegistry::class,
]);
