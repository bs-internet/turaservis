<?php

declare(strict_types=1);

namespace App\Support\Api;

/**
 * API'nin yetki kuralı: panelle aynı izinler. `api.{x}` adlı API rotası,
 * panelin `panel.{x}` iznini ister (ör. `api.service.index` → `panel.service.index`).
 * Böylece görevlere verilen izinler API'de ve MCP'de de aynen geçerlidir;
 * ayrı bir API yetki listesi yoktur. Modüllerin API rotaları da aynı kuralla
 * kendi panel izinlerine bağlanır.
 */
final class ApiPermission
{
    /** İzinden muaf (kişisel / giriş noktası) API rotaları. */
    private const EXEMPT = ['api.me', 'api.dashboard', 'api.search'];

    private const EXEMPT_PREFIXES = ['api.profile.'];

    /** API rotasının istediği panel izni; muafsa null. */
    public static function for(string $routeName): ?string
    {
        if (in_array($routeName, self::EXEMPT, true)) {
            return null;
        }

        foreach (self::EXEMPT_PREFIXES as $prefix) {
            if (str_starts_with($routeName, $prefix)) {
                return null;
            }
        }

        return str_starts_with($routeName, 'api.')
            ? 'panel.'.substr($routeName, 4)
            : $routeName;
    }
}
