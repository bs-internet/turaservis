<?php

declare(strict_types=1);

namespace App\Exceptions;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * Entegrasyon kuralları (eksik ayarla açma, kurulu olmayan entegrasyon)
 * ihlal edildiğinde uyarı bildirimiyle geri döner.
 */
class IntegrationGuardException extends RuntimeException
{
    public function render(Request $request): RedirectResponse
    {
        return back()->with('toast', [
            'type' => 'warning',
            'message' => $this->getMessage(),
        ]);
    }
}
