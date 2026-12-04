<?php

declare(strict_types=1);

use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Laravel\Sanctum\Http\Middleware\AuthenticateSession;

/*
 * Tura Servis API'si (/api/v1) ve MCP sunucusu (/mcp) yalnız API anahtarıyla
 * (Authorization: Bearer …) çalışır. Anahtarlar panelde Profil → API
 * Anahtarları'ndan oluşturulur; panel oturumu API'ye girmez.
 */
return [

    // Tarayıcı (SPA) oturumuyla API kullanılmaz.
    'stateful' => [],

    // Oturum guard'ı denenmez: yalnız Bearer anahtarı.
    'guard' => [],

    // Anahtarın süresi oluştururken seçilir (expires_at); genel bir süre yok.
    'expiration' => null,

    // Gizli tarama araçlarının tanıması için anahtar ön eki (ör. "tura_").
    'token_prefix' => env('SANCTUM_TOKEN_PREFIX', 'tura_'),

    'middleware' => [
        'authenticate_session' => AuthenticateSession::class,
        'encrypt_cookies' => EncryptCookies::class,
        'validate_csrf_token' => ValidateCsrfToken::class,
    ],

];
