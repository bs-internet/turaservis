<?php

declare(strict_types=1);

require dirname(__DIR__).'/vendor/autoload.php';

/*
 * Yereldeki `optimize` / `config:cache` / `event:cache` çıktıları testleri
 * etkilemesin: önbellek yolları var olmayan dosyalara yönlendirilir. Önbellekli
 * config test veritabanı yerine geliştirme veritabanını seçebilir; önbellekli
 * olay listesi yeni dinleyicileri görmez (auto-discovery).
 */
foreach (['APP_CONFIG_CACHE' => 'config', 'APP_ROUTES_CACHE' => 'routes', 'APP_EVENTS_CACHE' => 'events'] as $key => $file) {
    $path = __DIR__.'/cache/'.$file.'.php';

    if (is_file($path)) {
        throw new LogicException('Test önbelleği mevcut; testler önbelleksiz çalışmalıdır: '.$path);
    }

    putenv($key.'='.$path);
    $_ENV[$key] = $path;
    $_SERVER[$key] = $path;
}
