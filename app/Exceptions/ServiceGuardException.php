<?php

declare(strict_types=1);

namespace App\Exceptions;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * Servis iş kuralı ihlali (kapanmış kayda kalem eklemek, servisi olan müşteriyi
 * silmek, geçiş engeli vb.). `abort()` yerine kullanılır; genel 4xx sayfası
 * yerine kullanıcıya uyarı bildirimi olarak döner.
 */
class ServiceGuardException extends RuntimeException
{
    public function render(Request $request): RedirectResponse
    {
        return back()->with('toast', [
            'type' => 'warning',
            'message' => $this->getMessage(),
        ]);
    }
}
