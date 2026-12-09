<?php

declare(strict_types=1);

use App\Support\Security\TrustedProxies;

return [

    /*
    |--------------------------------------------------------------------------
    | Güvenilen vekil sunucular
    |--------------------------------------------------------------------------
    |
    | Site Cloudflare ya da başka bir ters vekilin arkasındaysa gerçek ziyaretçi
    | IP'si X-Forwarded-For başlığından okunur; aksi halde bütün ziyaretçiler
    | vekilin IP'sinden gelmiş görünür ve hız sınırları ortak kovada çalışır.
    | Boş: hiçbir vekile güvenilmez (doğrudan nginx → php-fpm kurulumları).
    | "*": isteği yapan sunucuya güvenilir (yalnız sunucuya vekil dışından
    | erişilemiyorsa). "cloudflare": Cloudflare'in yayımladığı IP aralıkları.
    | Ya da virgülle ayrılmış IP / CIDR (cloudflare ile karıştırılabilir).
    |
    */

    'proxies' => TrustedProxies::resolve(env('TRUSTED_PROXIES')),

];
