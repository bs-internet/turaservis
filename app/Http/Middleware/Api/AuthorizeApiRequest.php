<?php

declare(strict_types=1);

namespace App\Http\Middleware\Api;

use App\Enums\UserType;
use App\Models\PersonalAccessToken;
use App\Models\User;
use App\Support\Api\ApiPermission;
use App\Support\Permissions\UserHierarchy;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * API isteğinin yetkisi, sırayla:
 *
 * 1. Anahtar bir panel kullanıcısının ve kullanıcı giriş yapabilir durumda
 *    (pasif / askıdaki kullanıcının anahtarı çalışmaz).
 * 2. Değiştiren istek (POST/PUT/PATCH/DELETE) anahtarda `write` yeteneği ister;
 *    yalnız okuma anahtarı yalnız GET yapabilir.
 * 3. Rota adı panel iznine çevrilir (ApiPermission) ve kullanıcının görevi o
 *    izne sahip olmalıdır; Super Admin her izni geçer. Adsız rota yalnız
 *    Super Admin'e açıktır (panelle aynı kural).
 */
class AuthorizeApiRequest
{
    private const WRITE_METHODS = ['POST', 'PUT', 'PATCH', 'DELETE'];

    /**
     * @param  string|null  $mode  `mcp`: MCP uç noktası. Yalnız anahtar ve kullanıcı
     *                             denetlenir; her araç API'ye iç istek yaptığı için izin
     *                             ve yazma yeteneği o istekte ayrıca denetlenir.
     */
    public function handle(Request $request, Closure $next, ?string $mode = null): Response
    {
        $user = $request->user();

        abort_unless($user instanceof User && $user->user_type === UserType::Admin && $user->status->canLogin(), 403, __('Bu API anahtarı kullanılamaz.'));

        // Anahtarla doğrulanan kullanıcı uygulamanın varsayılan guard'ına (web)
        // konur: görev / izin paketi (Spatie) guard adını varsayılan guard'dan
        // okur; `sanctum` guard'ında kullanıcı sağlayıcısı olmadığı için görev
        // sorguları bozulur. Oturum açılmaz, çerez yazılmaz.
        Auth::shouldUse('web');
        Auth::guard('web')->setUser($user);

        $token = $user->currentAccessToken();

        if ($mode === 'mcp') {
            abort_unless($token instanceof PersonalAccessToken && $token->can(PersonalAccessToken::READ), 403, __('Bu API anahtarı kullanılamaz.'));

            return $next($request);
        }

        if (in_array(strtoupper($request->method()), self::WRITE_METHODS, true)) {
            abort_unless($token instanceof PersonalAccessToken && $token->can(PersonalAccessToken::WRITE), 403, __('Bu API anahtarı yalnız okuma içindir.'));
        } else {
            abort_unless($token instanceof PersonalAccessToken && $token->can(PersonalAccessToken::READ), 403, __('Bu API anahtarı kullanılamaz.'));
        }

        $name = $request->route()?->getName();

        if ($name === null) {
            abort_unless($user->hasRole(UserHierarchy::SUPER_ADMIN), 403);

            return $next($request);
        }

        $permission = ApiPermission::for($name);

        abort_unless($permission === null || $user->can($permission), 403, __('Bu işlem için yetkiniz yok.'));

        return $next($request);
    }
}
