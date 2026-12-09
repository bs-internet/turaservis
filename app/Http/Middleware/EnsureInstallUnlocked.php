<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\Install\InstallKey;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Kurulum sihirbazının veritabanı ve kurulum adımları, kurulum anahtarı
 * girilmeden çalışmaz (bkz. InstallKey). Doğrulamadan önce çalışır: anahtarı
 * bilmeyen kişi form alanları hakkında da bilgi almaz.
 */
class EnsureInstallUnlocked
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->session()->get(InstallKey::SESSION_KEY) !== true) {
            return to_route('install.show')->withErrors([
                'key' => __('Önce kurulum anahtarını girin.'),
            ]);
        }

        return $next($request);
    }
}
