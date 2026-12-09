<?php

declare(strict_types=1);

namespace App\Support\System;

use App\Models\User;
use App\Support\Branding;
use Illuminate\Http\Request;
use Illuminate\Routing\Exceptions\InvalidSignatureException;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Kullanıcı hiçbir zaman çıplak 4xx / 5xx hata sayfasıyla karşılaşmaz:
 *
 * - Form gönderimi ve gezinme hatalarında (yetki yok, kayıt silinmiş, oturum
 *   süresi dolmuş, çok fazla deneme, beklenmeyen hata) kullanıcı geldiği
 *   sayfaya anlaşılır bir uyarı bildirimiyle geri döner.
 * - Dönülecek sayfa yoksa (adres doğrudan açılmış, bağlantı geçersiz, sayfanın
 *   kendisi hata veriyor) sade bir bilgi sayfası gösterilir: ne olduğu ve
 *   nereye dönüleceği yazar.
 *
 * JSON isteyen istemciler (Inertia dışı) ve geliştirme ortamındaki 5xx hataları
 * (hata ayıklama sayfası) olduğu gibi bırakılır. Hata zaten günlüğe ve
 * ErrorAlerts ile işletme sahibine raporlanmıştır.
 */
final class FriendlyErrors
{
    public static function respond(Response $response, Throwable $e, Request $request): Response
    {
        $status = $response->getStatusCode();

        if ($status < 400 || self::passThrough($status, $request)) {
            return $response;
        }

        $message = self::message($status, $e, $response);
        $previous = self::previousUrl($request);

        if ($previous !== null && $request->hasSession()) {
            return redirect()->to($previous)->with('toast', [
                'type' => $status >= 500 ? 'error' : 'warning',
                'message' => $message,
            ]);
        }

        return self::page($status, $message, $request, $e);
    }

    private static function passThrough(int $status, Request $request): bool
    {
        // API / MCP istemcisi ve JSON isteyen istek ham hata yanıtını alır.
        if ($request->is('api/*', 'mcp') || ($request->wantsJson() && ! $request->header('X-Inertia'))) {
            return true;
        }

        return $status >= 500 && (bool) config('app.debug');
    }

    /**
     * Geri dönülecek sayfa: aynı sitede, bu istekten farklı bir adres. GET
     * isteğinde sayfanın kendisi hata verdiyse (ya da adres doğrudan açıldıysa)
     * geri dönüş döngü yaratır; o zaman bilgi sayfası gösterilir.
     */
    private static function previousUrl(Request $request): ?string
    {
        $previous = $request->headers->get('referer')
            ?? ($request->hasSession() ? $request->session()->previousUrl() : null);

        if (! is_string($previous) || $previous === '') {
            return null;
        }

        if (parse_url($previous, PHP_URL_HOST) !== $request->getHost()) {
            return null;
        }

        if (self::withoutQuery($previous) === self::withoutQuery($request->fullUrl()) && $request->isMethod('GET')) {
            return null;
        }

        return $previous;
    }

    private static function withoutQuery(string $url): string
    {
        return rtrim((string) strtok($url, '?#'), '/');
    }

    private static function message(int $status, Throwable $e, Response $response): string
    {
        return match (true) {
            $e instanceof InvalidSignatureException => __('Bu bağlantı geçersiz ya da süresi dolmuş. Size gönderilen son bağlantıyı kullanın ya da işletmeyle iletişime geçin.'),
            $status === 401 => __('Devam etmek için giriş yapın.'),
            $status === 403 => __('Bu işlem için yetkiniz yok. Gerekiyorsa işletme sahibinden yetki isteyin.'),
            $status === 404 => __('Aradığınız sayfa ya da kayıt bulunamadı. Silinmiş ya da adresi değişmiş olabilir.'),
            $status === 405 => __('Bu işlem bu şekilde yapılamaz. Sayfayı yenileyip tekrar deneyin.'),
            $status === 413 => __('Gönderilen dosya çok büyük. Daha küçük bir dosya seçin.'),
            $status === 419 => __('Sayfanın süresi doldu. Lütfen tekrar deneyin.'),
            $status === 429 => self::tooManyAttempts($response),
            $status === 503 => __('Sistem kısa süreli bakımda. Birkaç dakika sonra tekrar deneyin.'),
            $status >= 500 => __('Beklenmeyen bir sorun oluştu ve kaydedildi. Lütfen biraz sonra tekrar deneyin.'),
            default => __('İstek tamamlanamadı. Sayfayı yenileyip tekrar deneyin.'),
        };
    }

    private static function tooManyAttempts(Response $response): string
    {
        $seconds = (int) $response->headers->get('Retry-After', '0');

        return $seconds > 0
            ? __('Çok fazla deneme yapıldı. Lütfen :seconds saniye sonra tekrar deneyin.', ['seconds' => $seconds])
            : __('Çok fazla deneme yapıldı. Lütfen biraz bekleyip tekrar deneyin.');
    }

    private static function page(int $status, string $message, Request $request, Throwable $e): Response
    {
        [$homeUrl, $homeLabel] = self::home($request);

        try {
            $logo = Branding::logo();
            $name = Branding::name();
        } catch (Throwable) {
            $logo = asset('turaservis.png');
            $name = (string) config('app.name');
        }

        $props = [
            'title' => self::title($status, $e),
            'message' => $message,
            'home' => ['url' => $homeUrl, 'label' => $homeLabel],
            'business' => ['name' => $name, 'logo' => $logo],
        ];

        try {
            return Inertia::render('error', $props)->toResponse($request)->setStatusCode($status);
        } catch (Throwable) {
            // Sayfa çizilemedi (ör. derlenmiş dosyalar eksik): düz HTML yedeği.
            return response()->view('friendly-error', $props, $status);
        }
    }

    private static function title(int $status, Throwable $e): string
    {
        return match (true) {
            $e instanceof InvalidSignatureException => __('Bağlantı geçersiz'),
            $status === 403 => __('Erişim yok'),
            $status === 404 => __('Sayfa bulunamadı'),
            $status === 419 => __('Sayfanın süresi doldu'),
            $status === 429 => __('Biraz bekleyin'),
            $status === 503 => __('Bakımdayız'),
            $status >= 500 => __('Bir sorun oluştu'),
            default => __('İstek tamamlanamadı'),
        };
    }

    /**
     * @return array{0: string, 1: string}
     */
    private static function home(Request $request): array
    {
        $user = $request->user();

        if ($user instanceof User && $user->user_type->isAdmin()) {
            return [route('panel.dashboard'), __('Başlangıç sayfasına dön')];
        }

        if ($user instanceof User && $user->user_type->isMember()) {
            return [route('app.dashboard'), __('Hesabıma dön')];
        }

        return [route('login'), __('Giriş sayfasına git')];
    }
}
