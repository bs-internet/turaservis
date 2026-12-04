<?php

declare(strict_types=1);

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Enums\UserType;
use App\Http\Responses\PasswordResetLinkResponse;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Şifre sıfırlama bağlantısı isteğine her durumda aynı yanıt (hesap tespiti yok).
        $this->app->singleton(FailedPasswordResetLinkRequestResponse::class, PasswordResetLinkResponse::class);
        $this->app->singleton(SuccessfulPasswordResetLinkRequestResponse::class, PasswordResetLinkResponse::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureActions();
        $this->configureViews();
        $this->configureRateLimiting();
        $this->configureLoginTracking();
    }

    /**
     * Configure Fortify actions.
     */
    private function configureActions(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::createUsersUsing(CreateNewUser::class);

        // Pasif kullanıcı ve üyeliği kapalı müşteri oturum açamaz (2FA adımına da geçemez).
        // Durum, şifre doğrulandıktan sonra söylenir; böylece hesap tespiti yapılamaz.
        Fortify::authenticateUsing(function (Request $request): ?User {
            $user = User::query()->where('email', (string) $request->input(Fortify::username()))->first();

            if (! $user || ! Hash::check((string) $request->input('password'), $user->password)) {
                return null;
            }

            if (! $user->status->canLogin()) {
                throw ValidationException::withMessages([Fortify::username() => __('auth.account_passive')]);
            }

            if ($user->user_type === UserType::Member && ! $user->hasAppAccess()) {
                throw ValidationException::withMessages([Fortify::username() => 'Üyeliğiniz açık değil. Servis işletmesiyle iletişime geçin.']);
            }

            return $user;
        });
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {
        Fortify::loginView(fn (Request $request) => Inertia::render('auth/login', [
            'canResetPassword' => Features::enabled(Features::resetPasswords()),
            'status' => $request->session()->get('status'),
        ]));

        Fortify::resetPasswordView(fn (Request $request) => Inertia::render('auth/reset-password', [
            'email' => $request->email,
            'token' => $request->route('token'),
        ]));

        Fortify::requestPasswordResetLinkView(fn (Request $request) => Inertia::render('auth/forgot-password', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::verifyEmailView(fn (Request $request) => Inertia::render('auth/verify-email', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::twoFactorChallengeView(fn () => Inertia::render('auth/two-factor-challenge'));

        Fortify::confirmPasswordView(fn () => Inertia::render('auth/confirm-password'));
    }

    /**
     * Configure rate limiting.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())).'|'.$request->ip());

            // E-posta+IP başına 5/dk; tek IP'den çok sayıda hesaba parola denemesine karşı IP başına 30/dk;
            // çok IP'den tek hesaba dağıtık denemeye karşı hesap başına saatte 30.
            return [
                Limit::perMinute(5)->by($throttleKey),
                Limit::perMinute(30)->by('ip|'.$request->ip()),
                Limit::perHour(30)->by('account|'.Str::transliterate(Str::lower((string) $request->input(Fortify::username())))),
            ];
        });

        // Spam kayıt koruması: IP başına dakikada 5 deneme.
        RateLimiter::for('register', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        // Şifre sıfırlama maili spam'i: e-posta + IP başına dakikada 3 deneme.
        // Rotalara ThrottlePasswordResets ara katmanı uygular (config/fortify.php).
        RateLimiter::for('password-email', function (Request $request) {
            $key = Str::transliterate(Str::lower((string) $request->input('email')).'|'.$request->ip());

            return Limit::perMinute(3)->by($key);
        });

        // Şifre sıfırlama tamamlama: IP başına dakikada 3 deneme.
        RateLimiter::for('password-update', function (Request $request) {
            return Limit::perMinute(3)->by($request->ip());
        });
    }

    /**
     * Configure login tracking and session preferences.
     */
    private function configureLoginTracking(): void
    {
        Event::listen(Login::class, function (Login $event) {
            /** @var User $user */
            $user = $event->user;

            // Son giriş tarihini güncelle
            $user->forceFill([
                'last_login_at' => now(),
            ])->save();

            // loadMissing ile dil ilişkisini verimli çekiyoruz
            $user->loadMissing('language');

            session([
                'locale' => $user->language?->code ?? $user->getAttribute('locale') ?? config('app.locale'),
                'timezone' => $user->timezone ?? config('app.timezone'),
            ]);
        });
    }
}
