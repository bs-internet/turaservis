<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Modül Keşif Yolları
    |--------------------------------------------------------------------------
    |
    | Modüller composer ile yüklenip Laravel auto-discovery tarafından boot
    | edilir. Bu yollar yalnızca `turaservis:install` / `turaservis:uninstall`
    | komutlarının ve "Eklentiler" ekranının module.json dosyalarını
    | bulabilmesi içindir (salt-okur metadata).
    |
    | Yalnız `bsinternet/turaservis-…` paketleri taranır: aynı vendor'daki
    | başka ürünlerin paketleri Tura Servis modülü sanılmasın. Yerelde
    | modüller kardeş klasörlerde (`../turaservis-…`) geliştirilir ve
    | composer path repository ile vendor'a symlink'lenir.
    |
    | Bu glob derleme araçlarında da statik olarak geçer (config okuyamazlar):
    | resources/js/app.tsx, resources/css/app.css ve tsconfig.json.
    |
    */
    'module_discovery_paths' => [
        base_path('vendor/bsinternet/turaservis-*/module.json'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Modül Vendor'ları
    |--------------------------------------------------------------------------
    |
    | Modül paketlerinin composer vendor adı. Modül sayfaları host'a
    | kopyalanmaz; `vendor/{vendor}/turaservis-{anahtar}/resources/js/pages`
    | klasöründen çözülür (bkz. App\Support\InertiaPage, resources/js/app.tsx).
    |
    */
    'module_vendors' => ['bsinternet'],

    /*
    |--------------------------------------------------------------------------
    | Modül Durumu
    |--------------------------------------------------------------------------
    |
    | Panelden kapatılan modüller bu dosyada tutulur (storage/ altına göre).
    | Kapalı modülün paketi Laravel auto-discovery'de atlanır: provider'ı hiç
    | yüklenmez, rotası / menüsü / kancası devreye girmez. Verisi silinmez;
    | yeniden açınca kaldığı yerden devam eder. Veritabanı yerine dosya
    | kullanılır çünkü provider'lar veritabanından önce yüklenir.
    |
    */
    'module_state' => storage_path(env('TURASERVIS_MODULE_STATE', 'app/modules.json')),

    /*
    |--------------------------------------------------------------------------
    | Kurulum
    |--------------------------------------------------------------------------
    |
    | Kurulum sihirbazı bitince `.env`'e TURASERVIS_INSTALLED=true yazılır;
    | kurulu sistemde /kurulum kapanır. "true" / "1" / "false" / "0" bool'a
    | çevrilir; değer yoksa null (Sahip / Super Admin varsa kurulu sayılır).
    |
    */
    'installed' => env('TURASERVIS_INSTALLED') === null
        ? null
        : filter_var(env('TURASERVIS_INSTALLED'), FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE),

    /*
    |--------------------------------------------------------------------------
    | Yedek
    |--------------------------------------------------------------------------
    |
    | `turaservis:backup` her gece veritabanının yedeğini storage/app/private/
    | backups altına alır (sunucuda mysqldump gerekir); en yeni `keep` yedek
    | tutulur.
    |
    */
    'backup' => [
        'keep' => (int) env('TURASERVIS_BACKUP_KEEP', 14),
        // Sunucu dışı kopya: config/filesystems.php'deki bir disk (ör. s3, ftp,
        // sftp). Boşsa yedek yalnız bu sunucuda kalır.
        'disk' => env('TURASERVIS_BACKUP_DISK'),
        // Sunucu dışı kopya AES-256 şifreli zip olarak gönderilir (boşsa şifresiz).
        'password' => env('TURASERVIS_BACKUP_PASSWORD'),
        // Günlük yedeğin şifreli zip olarak e-postayla gönderimi. Panelden
        // (Genel Ayarlar › Yedekleme) girilen değerler önce gelir; boşsa bunlar.
        'mail_to' => env('TURASERVIS_BACKUP_MAIL_TO', ''),
        'mail_password' => env('TURASERVIS_BACKUP_MAIL_PASSWORD', ''),
    ],

    /*
    |--------------------------------------------------------------------------
    | İçerik Güvenlik Politikası (CSP)
    |--------------------------------------------------------------------------
    |
    | enforce (varsayılan; kurala uymayan betik / kaynak engellenir), report
    | (tarayıcı yalnız bildirir; bir eklenti dış kaynak yüklüyorsa geçici olarak)
    | ya da off. Eklentiler dış adreslerini `security.csp` filtresiyle ekler.
    |
    */
    'csp' => env('TURASERVIS_CSP', 'enforce'),

    /*
    |--------------------------------------------------------------------------
    | Dış adres denetimi (SSRF)
    |--------------------------------------------------------------------------
    |
    | Sunucunun istek attığı, kullanıcının yazdığı adresler (entegrasyon adresi,
    | eklentilerin webhook'ları) herkese açık bir sunucuya gitmeli; iç ağ /
    | bulut meta veri adresleri reddedilir (App\Support\Security\PublicUrl).
    | Boşsa local ve testing dışında açık.
    |
    */
    'security' => [
        'public_urls' => env('TURASERVIS_PUBLIC_URL_CHECK') === null
            ? null
            : filter_var(env('TURASERVIS_PUBLIC_URL_CHECK'), FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE),
    ],

    /*
    |--------------------------------------------------------------------------
    | Hata Bildirimi
    |--------------------------------------------------------------------------
    |
    | Raporlanan hata günlüğe yazılır; açıksa (boşsa yalnız canlıda) ayrıca
    | e-posta + panel bildirimi gider: `to` adreslerine, yoksa işletme
    | sahibine ve Super Admin'lere. Aynı hata `throttle` dakikada bir kez.
    |
    */
    'error_alerts' => [
        'enabled' => env('TURASERVIS_ERROR_ALERTS') === null
            ? null
            : filter_var(env('TURASERVIS_ERROR_ALERTS'), FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE),
        'to' => env('TURASERVIS_ERROR_ALERTS_TO', ''),
        'throttle' => (int) env('TURASERVIS_ERROR_ALERTS_THROTTLE', 60),
    ],

    /*
    |--------------------------------------------------------------------------
    | Kuyruk (paylaşımlı hosting)
    |--------------------------------------------------------------------------
    |
    | true: zamanlayıcı her dakika kuyruğu boşaltır (`queue:work --stop-when-empty`),
    | yalnız cron kurmak yeter. Supervisor ile sürekli çalışan bir işleyici varsa
    | false yapılabilir (ikisi birlikte de sorunsuz çalışır).
    |
    */
    'queue_via_scheduler' => filter_var(env('TURASERVIS_QUEUE_VIA_SCHEDULER', true), FILTER_VALIDATE_BOOL),

    /*
    |--------------------------------------------------------------------------
    | API ve MCP
    |--------------------------------------------------------------------------
    |
    | REST API (/api/v1) ve MCP sunucusu (/mcp) aynı API anahtarlarıyla çalışır
    | (Profil → API Anahtarları). `api_enabled` false ise ikisi de 404 döner.
    | `api_rate_limit`: anahtar başına dakikadaki istek sayısı.
    |
    */
    'api_enabled' => filter_var(env('TURASERVIS_API_ENABLED', true), FILTER_VALIDATE_BOOL),
    'api_rate_limit' => (int) env('TURASERVIS_API_RATE_LIMIT', 120),
];
