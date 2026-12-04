<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\ServiceRecord;
use App\Support\Registry\ExtensionRegistry;
use App\Support\Service\ServiceDocument;
use App\Support\Service\ServiceTrackingLink;
use App\Support\Service\TrackingAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Exceptions\InvalidSignatureException;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Müşterinin servis takip sayfası: `/takip/{record}`, imzalı bağlantı +
 * kayıt fişindeki takip şifresi (oturum gerekmez), salt okunur. Fişte
 * olandan fazlasını göstermez; arama motorlarına kapalıdır (noindex).
 */
class TrackingController extends Controller
{
    public function show(Request $request, ServiceRecord $record, ExtensionRegistry $extensions): Response
    {
        $this->ensureValid($record);

        if (! TrackingAccess::unlocked($request, $record)) {
            return Inertia::render('tracking/unlock', [
                'number' => $record->number,
            ]);
        }

        return Inertia::render('tracking/show', [
            'doc' => ServiceDocument::make($record, ServiceDocument::TRACKING),
            'history' => ServiceDocument::history($record),
            // Modüllerin takip sayfasına verdiği veri.
            'extensions' => $extensions->detailFor('tracking', $record, $request),
        ]);
    }

    public function unlock(Request $request, ServiceRecord $record): RedirectResponse
    {
        $this->ensureValid($record);

        $request->validate(['code' => ['required', 'string', 'max:20']], [], ['code' => 'takip şifresi']);

        if (! TrackingAccess::matches($record, $request->string('code')->toString())) {
            throw ValidationException::withMessages(['code' => 'Takip şifresi hatalı. Şifre kayıt fişinizde yazılıdır.']);
        }

        TrackingAccess::unlock($request, $record);

        return redirect()->to(ServiceTrackingLink::url($record));
    }

    // Servis kapandıktan bir süre sonra bağlantı geçersiz olur (fişteki QR
    // cihaz serviste kaldıkça çalışır). Müşteri anlamlı bir ileti görür.
    private function ensureValid(ServiceRecord $record): void
    {
        if (ServiceTrackingLink::expired($record)) {
            throw new InvalidSignatureException;
        }
    }
}
