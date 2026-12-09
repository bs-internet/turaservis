<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\UserType;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware for ensuring user is active.
 *
 * Checks the authenticated user's status and prevents
 * access for users with passive status.
 */
class EnsureActiveUser
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Müşteri (member) yalnız üyeliği panelden açıldıysa girebilir.
        if ($user && $user->user_type === UserType::Member && ! $user->hasAppAccess()) {
            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->with('error', 'Üyeliğiniz açık değil. Servis işletmesiyle iletişime geçin.');
        }

        if ($user && ! $user->status->canLogin()) {
            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->with('error', __('auth.account_passive'));
        }

        return $next($request);
    }
}
