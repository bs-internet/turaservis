<?php

declare(strict_types=1);

namespace App\Http\Controllers\Panel\Service;

use App\Events\Panel\Service\ServiceDocumentEmailRequestedEvent;
use App\Exceptions\ServiceGuardException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\Service\SendServiceDocumentRequest;
use App\Models\ServiceRecord;
use App\Models\User;
use App\Support\Service\ServiceDocument;
use App\Support\Service\ServiceTrackingLink;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * Yazdırılabilir kabul / teslim fişi (A5, tarayıcıdan yazdırılır) ve fişin
 * PDF ekli e-postayla gönderilmesi.
 */
class ServiceReceiptsController extends Controller
{
    public function show(ServiceRecord $record, string $type): View
    {
        if ($type === ServiceDocument::DELIVERY && $record->delivered_at === null) {
            throw new ServiceGuardException('Teslim edilmemiş kaydın teslim fişi basılamaz.');
        }

        return view('receipts.service', [
            'doc' => ServiceDocument::make($record, $type),
            'trackingUrl' => ServiceTrackingLink::url($record),
            'qr' => ServiceTrackingLink::qrSvg($record),
            // QR ile açılan takip sayfası bu şifreyi ister.
            'trackingCode' => $record->tracking_code,
        ]);
    }

    /** Fişi (PDF ekli) e-postayla gönderir; alıcı müşterinin adresi ya da yazılan adres. */
    public function email(SendServiceDocumentRequest $request, ServiceRecord $record): RedirectResponse
    {
        $type = $request->string('type')->toString();

        if ($type === ServiceDocument::DELIVERY && $record->delivered_at === null) {
            throw new ServiceGuardException('Teslim edilmemiş kaydın teslim fişi gönderilemez.');
        }

        /** @var User $causer */
        $causer = $request->user();
        $email = $request->string('email')->toString();

        ServiceDocumentEmailRequestedEvent::dispatch($record, $type, $email, $causer);

        return back()->with('toast', ['type' => 'success', 'message' => "Fiş {$email} adresine gönderildi."]);
    }
}
