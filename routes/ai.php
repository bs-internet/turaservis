<?php

declare(strict_types=1);

use App\Mcp\Servers\TuraServisServer;
use Laravel\Mcp\Facades\Mcp;

/*
|--------------------------------------------------------------------------
| MCP sunucusu (/mcp)
|--------------------------------------------------------------------------
|
| Yapay zekâ asistanları için (Claude vb.). REST API ile aynı API anahtarı
| (Authorization: Bearer …) kullanılır; her araç bir API uç noktasına iç
| istek yapar, yetki ve doğrulama API'dekiyle aynıdır. Ayrıntı: docs/api.md.
|
*/

Mcp::web('/mcp', TuraServisServer::class)
    ->middleware(['api_prepare', 'auth:sanctum', 'throttle:api', 'api_authorize:mcp'])
    ->name('mcp');
