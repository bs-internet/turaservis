<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Fortify'ın şifre sıfırlama rotalarına (bağlantı isteme / yeni şifre) hız
 * sınırı uygular. Fortify bu rotalar için sınırlayıcı seçeneği sunmadığından
 * ara katman Fortify'ın rota grubuna eklenir (config/fortify.php) ve rota
 * adına göre çalışır. Sınırlayıcılar FortifyServiceProvider'da tanımlıdır.
 *
 * Sınır aşılınca 429 sayfası yerine formun e-posta alanında anlaşılır bir
 * uyarıyla geri döner.
 */
class ThrottlePasswordResets
{
    /** @var array<string, string> rota adı => sınırlayıcı adı */
    private const LIMITERS = [
        'password.email' => 'password-email',
        'password.update' => 'password-update',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $limiter = self::LIMITERS[(string) $request->route()?->getName()] ?? null;
        $callback = $limiter !== null ? RateLimiter::limiter($limiter) : null;

        if ($callback === null || $request->isMethodSafe()) {
            return $next($request);
        }

        $limit = $callback($request);

        if (! $limit instanceof Limit) {
            return $next($request);
        }

        $key = $limiter.'|'.$limit->key;

        if (RateLimiter::tooManyAttempts($key, $limit->maxAttempts)) {
            $seconds = RateLimiter::availableIn($key);

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => __('Çok fazla deneme yapıldı. Lütfen :seconds saniye sonra tekrar deneyin.', ['seconds' => $seconds])]);
        }

        RateLimiter::hit($key, $limit->decaySeconds);

        return $next($request);
    }
}
