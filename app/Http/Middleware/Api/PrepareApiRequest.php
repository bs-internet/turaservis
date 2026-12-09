<?php

declare(strict_types=1);

namespace App\Http\Middleware\Api;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * API ve MCP istekleri her zaman JSON ister: doğrulama hataları 422 JSON,
 * yetki hataları 401/403 JSON döner (panelin yönlendirmeli hata sayfaları
 * devreye girmez). API kapatıldıysa (TURASERVIS_API_ENABLED=false) 404.
 */
class PrepareApiRequest
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless((bool) config('turaservis.api_enabled', true), 404);

        $request->headers->set('Accept', 'application/json');

        return $next($request);
    }
}
