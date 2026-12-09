<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\PersonalAccessToken;
use App\Support\Install\EnvironmentFile;
use App\Support\Install\InstallKey;
use App\Support\Install\InstallState;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Sanctum\Sanctum;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(InstallKey::class, fn () => new InstallKey(storage_path('app/private/kurulum-anahtari.txt')));
        $this->app->singleton(InstallState::class, fn () => new InstallState($this->app->make(EnvironmentFile::class)));
        $this->app->singleton(EnvironmentFile::class, fn () => new EnvironmentFile(
            $this->app->basePath('.env'),
            $this->app->basePath('.env.example'),
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureAuthorization();
        $this->configureUserPreferences();
        $this->prepareForInstallation();

        // API anahtarları UUID'li kendi modelimizde.
        Sanctum::usePersonalAccessTokenModel(PersonalAccessToken::class);

        // API ve MCP: anahtar başına dakikada 120 istek (MCP aracı içeride API'yi
        // çağırdığı için bir araç çağrısı iki istek sayılır).
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute((int) config('turaservis.api_rate_limit', 120))
            ->by((string) ($request->user()?->currentAccessToken()?->getKey() ?? $request->ip())));

        // Takip şifresi denemesi: kayıt + IP başına dakikada 5.
        RateLimiter::for('tracking-unlock', fn (Request $request) => Limit::perMinute(5)
            // Throttle bağlamadan önce çalışır: parametre ham kimlik ya da model olabilir.
            ->by((string) (is_object($record = $request->route('record')) ? $record->getKey() : $record).'|'.$request->ip()));
    }

    /**
     * Kurulmamış sistem: veritabanı henüz yok. Oturum / önbellek / kuyruk
     * dosyaya ve senkrona alınır ki kurulum sihirbazı çalışabilsin; uygulama
     * anahtarı yoksa üretilip `.env`'e yazılır (çerez şifrelemesi için).
     */
    private function prepareForInstallation(): void
    {
        if ($this->app->runningUnitTests() || $this->app->make(InstallState::class)->installed()) {
            return;
        }

        config([
            'session.driver' => 'file',
            'cache.default' => 'file',
            'queue.default' => 'sync',
        ]);

        if ((string) config('app.key') === '') {
            $key = 'base64:'.base64_encode(random_bytes(32));

            try {
                $this->app->make(EnvironmentFile::class)->set(['APP_KEY' => $key]);
            } catch (Throwable) {
                // .env yazılamıyor: gereksinim ekranı bunu gösterir; anahtar bu istek için geçerli.
            }

            config(['app.key' => $key]);
        }
    }

    /**
     * Super Admin görevi TÜM yetkilere otomatik sahip — Spatie permission listesine
     * eklenmesine gerek yok. Diğer görevler yalnızca açıkça atanmış izinlerle çalışır.
     */
    protected function configureAuthorization(): void
    {
        Gate::before(function ($user, $ability) {
            return $user->hasRole('Super Admin') ? true : null;
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        // Üretim dışında N+1'i erken yakala: lazy loading'i yasakla.
        Model::preventLazyLoading(! app()->isProduction());

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }

    protected function configureUserPreferences(): void
    {
        // View render edilmeden önce (Inertia dahil) ayarları uygula
        view()->composer('*', function () {
            if (Auth::check()) {
                // Session'dan al, yoksa config'deki varsayılanı kullan
                $locale = session('locale', config('app.locale'));
                $timezone = session('timezone', config('app.timezone'));

                // Sistem ayarlarını çalışma zamanında güncelle
                app()->setLocale($locale);
                config(['app.timezone' => $timezone]);
                date_default_timezone_set($timezone);

                // Carbon için immutable desteğini ve yerelleştirmeyi koru[cite: 2]
                Carbon::setLocale($locale);
            }
        });
    }
}
