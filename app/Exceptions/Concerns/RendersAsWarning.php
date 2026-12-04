<?php

declare(strict_types=1);

namespace App\Exceptions\Concerns;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Alan kuralı ihlali (ör. "teslim edilmemiş kaydın teslim fişi basılamaz"):
 * panelde geldiği sayfaya uyarı bildirimiyle döner; API'de (JSON isteyen,
 * Inertia olmayan istek) 422 ve aynı mesajla yanıtlanır.
 */
trait RendersAsWarning
{
    public function render(Request $request): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson() && ! $request->header('X-Inertia')) {
            return response()->json(['message' => $this->getMessage()], 422);
        }

        return back()->with('toast', [
            'type' => 'warning',
            'message' => $this->getMessage(),
        ]);
    }
}
