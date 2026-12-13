<?php

declare(strict_types=1);

namespace App\Support\Service;

use App\Http\Resources\Panel\Service\ServiceRecordResource;
use App\Models\ServiceRecord;
use App\Support\Options\FormOptions;
use App\Support\Registry\ExtensionRegistry;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Servis kaydı sekme sayfalarının ortak verisi: başlık (numara, durum,
 * eylemler), sekmeler ve kayıt. Çekirdeğin sekmeleri (Genel, İşlem ve
 * Tahsilat, Notlar, Geçmiş) ve modüllerin `ExtensionRegistry::tab()` ile
 * eklediği sekme sayfaları aynı başlığı bununla çizer:
 *
 * ```php
 * // Modül denetleyicisi (ör. Teklifler sekmesi):
 * return app(ServiceRecordPage::class)->render('panel/teklif/index', $record, ['quotes' => …]);
 * ```
 *
 * Ön yüzde sayfa `ServiceRecordShell` bileşeniyle sarılır
 * (`@/components/service/record-shell`).
 */
final class ServiceRecordPage
{
    public function __construct(
        private readonly ServiceTransitions $transitions,
        private readonly ExtensionRegistry $extensions,
        private readonly Request $request,
    ) {}

    /**
     * @param  array<string, mixed>  $extra  sekmeye özgü veriler
     */
    public function render(string $page, ServiceRecord $record, array $extra = []): Response
    {
        return Inertia::render($page, [...$extra, ...$this->props($record)]);
    }

    /**
     * @return array<string, mixed>
     */
    public function props(ServiceRecord $record): array
    {
        $record->load([
            'status',
            'customer.member',
            'equipment.brand:id,name',
            'equipment.category.parent:id,name',
            'receiver:id,name',
            'items',
            'payments.receiver:id,name',
            'notes.user:id,name',
            'statusChanges.changer:id,name',
            'delivery.deliverer:id,name',
            'delivery.carrier',
            'arrivalCarrier',
        ]);

        return [
            'record' => ServiceRecordResource::make($record),
            'transitions' => $this->transitions->options($record),
            'closing' => [
                'deliver' => $record->isClosed() ? null : ($this->transitions->closingBlockers($record, ServiceTransitions::ACTION_DELIVER)[0] ?? null),
                'cancel' => $record->isClosed() ? null : ($this->transitions->closingBlockers($record, ServiceTransitions::ACTION_CANCEL)[0] ?? null),
            ],
            'trackingUrl' => ServiceTrackingLink::url($record),
            // Teslim penceresindeki tahsilat ve Ödemeler sekmesi.
            'paymentMethods' => FormOptions::paymentMethods(),
            // Teslim penceresi (kargoyla gönder) ve kayıt bilgileri (kargoyla geldi).
            'carriers' => Cargo::options(),
            // Modüllerin sekmeleri ve yuvalarına verdiği veri.
            'extensionTabs' => $this->extensions->tabsFor('service', $record, $this->request->user()),
            'extensions' => $this->extensions->detailFor('service', $record, $this->request),
        ];
    }
}
