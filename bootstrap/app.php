<?php

declare(strict_types=1);

use App\Http\Middleware\Api\AuthorizeApiRequest;
use App\Http\Middleware\Api\PrepareApiRequest;
use App\Http\Middleware\BindCurrentAccount;
use App\Http\Middleware\EnsureActiveUser;
use App\Http\Middleware\EnsureInstalled;
use App\Http\Middleware\EnsureRecordInScope;
use App\Http\Middleware\EnsureRoutePermission;
use App\Http\Middleware\EnsureUserType;
use App\Http\Middleware\EnsureWriteAccess;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\NoIndex;
use App\Http\Middleware\SetSecurityHeaders;
use App\Http\Middleware\ThrottleAccountSecurity;
use App\Support\Install\InstallState;
use App\Support\Modules\ModulePackageManifest;
use App\Support\Modules\ModuleState;
use App\Support\System\ErrorAlerts;
use App\Support\System\FriendlyErrors;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\PackageManifest;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;
use Symfony\Component\HttpFoundation\Response;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            Route::middleware('web')
                ->prefix('panel')
                ->name('panel.')
                ->group(base_path('routes/panel.php'));

            // REST API: yalnız API anahtarıyla (Bearer). Yetki panelle aynı izinler
            // (api.{x} rotası panel.{x} iznini ister); bkz. AuthorizeApiRequest.
            Route::middleware(['api', 'api_prepare', 'auth:sanctum', 'throttle:api', 'api_authorize', 'write_access', 'record_scope'])
                ->prefix('api/v1')
                ->name('api.')
                ->group(base_path('routes/api.php'));

            Route::middleware('web')
                ->prefix('app')
                ->name('app.')
                ->group(base_path('routes/app.php'));

            // Kurulum sihirbazı yalnız kurulmamış sistemde yüklenir. Konsolda (Wayfinder
            // üretimi, testler) her zaman yüklenir; kurulu sistemde EnsureInstalled yine 404 verir.
            if (app()->runningInConsole() || ! app(InstallState::class)->installed()) {
                Route::middleware('installer')->group(base_path('routes/install.php'));
            }
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'user_type' => EnsureUserType::class,
            'active_user' => EnsureActiveUser::class,
            'write_access' => EnsureWriteAccess::class,
            'bind_account' => BindCurrentAccount::class,
            'route_permission' => EnsureRoutePermission::class,
            'record_scope' => EnsureRecordInScope::class,
            'noindex' => NoIndex::class,
            'api_prepare' => PrepareApiRequest::class,
            'api_authorize' => AuthorizeApiRequest::class,
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);

        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        // Host başlığı zehirlemesine karşı yalnız APP_URL alan adı (ve alt alan
        // adları) kabul edilir. Kurulumdan önce APP_URL henüz doğru olmayabileceği
        // için kısıt kurulum bitince devreye girer. Yerel ortamda ve testte kapalı.
        $middleware->trustHosts(at: function (): array {
            $host = parse_url((string) config('app.url'), PHP_URL_HOST);

            return is_string($host) && $host !== '' && app(InstallState::class)->installed()
                ? ['^(.+\.)?'.preg_quote($host).'$']
                : [];
        }, subdomains: false);

        // CSP ihlal bildirimini tarayıcı kendisi gönderir (CSRF belirteci taşımaz).
        $middleware->validateCsrfTokens(except: ['csp-report']);

        $middleware->web(append: [
            HandleAppearance::class,
            HandleInertiaRequests::class,
            // LiteSpeed tek başlığı 4 KB ile sınırlar; tüm parçaları listeleyen Link başlığı isteği 500 ile keser.
            AddLinkHeadersForPreloadedAssets::using(20),
            AuthenticateSession::class,
            SetSecurityHeaders::class,
            ThrottleAccountSecurity::class,
        ]);

        // Kurulmamış sistemde her istek kurulum sihirbazına gider.
        $middleware->prepend(EnsureInstalled::class);

        // Kurulum sihirbazı: veritabanına dokunan ara katmanlar (oturum
        // doğrulama vb.) olmadan; oturum kurulum boyunca dosyada tutulur.
        $middleware->group('installer', [
            EncryptCookies::class,
            AddQueuedCookiesToResponse::class,
            StartSession::class,
            ShareErrorsFromSession::class,
            PreventRequestForgery::class,
            SubstituteBindings::class,
            HandleInertiaRequests::class,
            SetSecurityHeaders::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // API ve MCP hataları her zaman JSON (anahtar eksikse 401, yetki yoksa 403, doğrulama 422).
        $exceptions->shouldRenderJsonWhen(fn (Request $request): bool => $request->is('api/*', 'mcp') || $request->expectsJson());

        // Raporlanan hata günlüğe yazılır; canlıda işletme sahibine ayrıca bildirilir (ErrorAlerts).
        $exceptions->report(fn (Throwable $e) => ErrorAlerts::capture($e));

        // Kullanıcı çıplak 4xx / 5xx sayfası görmez: geldiği sayfaya anlaşılır bir
        // uyarıyla döner ya da sade bir bilgi sayfası görür (bkz. FriendlyErrors).
        $exceptions->respond(fn (Response $response, Throwable $e, Request $request) => FriendlyErrors::respond($response, $e, $request));
    })->create();

// Panelden kapatılan modüllerin paketleri auto-discovery'de atlanır (bkz. ModulePackageManifest).
// Bu bağlar, provider'lar kaydedilmeden (yapılandırma yüklendikten sonra) çözülür.
$app->singleton(ModuleState::class, fn (Application $app) => new ModuleState(
    (string) $app->make('config')->get('turaservis.module_state', $app->storagePath('app/modules.json')),
));

$app->singleton(PackageManifest::class, fn (Application $app) => new ModulePackageManifest(
    new Filesystem, $app->basePath(), $app->getCachedPackagesPath(), $app->make(ModuleState::class),
));
$app->alias(PackageManifest::class, ModulePackageManifest::class);

/*
 * Paylaşımlı hosting (DirectAdmin / cPanel): belge kökü değiştirilemiyorsa genel klasör `public/`
 * yerine `public_html` olur. Uygulama doğrudan alan adı klasöründeyse (alan/{app, vendor, …,
 * public_html}) ya da public_html'in yanındaki bir klasördeyse (alan/{uygulama, public_html})
 * derlenmiş dosyalar, `storage` bağlantısı ve index.php public_html'dedir.
 */
foreach ([dirname(__DIR__).'/public_html', dirname(__DIR__, 2).'/public_html'] as $sharedPublic) {
    if (is_file($sharedPublic.'/index.php')) {
        $app->usePublicPath($sharedPublic);

        break;
    }
}

return $app;
