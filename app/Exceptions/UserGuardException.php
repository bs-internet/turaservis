<?php

declare(strict_types=1);

namespace App\Exceptions;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * Kullanıcı / görev yönetimindeki koruma kuralları (hiyerarşi, kendini
 * değiştirme, sistemin yönettiği görev) ihlal edildiğinde uyarı bildirimiyle
 * geri döner.
 */
class UserGuardException extends RuntimeException
{
    public function render(Request $request): RedirectResponse
    {
        return back()->with('toast', [
            'type' => 'warning',
            'message' => $this->getMessage(),
        ]);
    }
}
