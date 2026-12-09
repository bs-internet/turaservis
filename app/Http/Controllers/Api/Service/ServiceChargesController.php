<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Service;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Panel\Service\RecordPaymentRequest;
use App\Http\Requests\Panel\Service\SaveServiceItemRequest;
use App\Http\Resources\Panel\Service\ServiceRecordResource;
use App\Models\Payment;
use App\Models\ServiceItem;
use App\Models\ServiceRecord;
use App\Services\Panel\Service\ServiceChargeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * İşlem kalemleri (parça / işçilik) ve tahsilatlar. Tutarlar kuruş (tamsayı)
 * olarak döner; gönderirken ondalıklı tutar ("1250.50") yazılır.
 */
class ServiceChargesController extends ApiController
{
    public function __construct(private readonly ServiceChargeService $service) {}

    public function storeItem(SaveServiceItemRequest $request, ServiceRecord $record): JsonResponse
    {
        /** @var array{type: string, description: string, quantity: string|float, unit_price: string, tax_rate: string|float} $data */
        $data = $request->validated();

        $this->service->addItem($record, $data, $this->causer($request));

        return $this->done('Kalem eklendi.', $this->charges($record, $request), 201);
    }

    public function updateItem(SaveServiceItemRequest $request, ServiceRecord $record, ServiceItem $item): JsonResponse
    {
        /** @var array{type: string, description: string, quantity: string|float, unit_price: string, tax_rate: string|float} $data */
        $data = $request->validated();

        $this->service->updateItem($record, $item, $data, $this->causer($request));

        return $this->done('Kalem güncellendi.', $this->charges($record, $request));
    }

    public function destroyItem(Request $request, ServiceRecord $record, ServiceItem $item): JsonResponse
    {
        $this->service->removeItem($record, $item, $this->causer($request));

        return $this->done('Kalem silindi.', $this->charges($record, $request));
    }

    public function storePayment(RecordPaymentRequest $request, ServiceRecord $record): JsonResponse
    {
        /** @var array{amount: string, method: string, note?: ?string} $data */
        $data = $request->validated();

        $this->service->recordPayment($record, $data, $this->causer($request));

        return $this->done('Tahsilat kaydedildi.', $this->charges($record, $request), 201);
    }

    public function destroyPayment(Request $request, ServiceRecord $record, Payment $payment): JsonResponse
    {
        $this->service->removePayment($record, $payment, $this->causer($request));

        return $this->done('Tahsilat silindi.', $this->charges($record, $request));
    }

    /**
     * Kaydın güncel tutarları, kalemleri ve tahsilatları.
     *
     * @return array<string, mixed>
     */
    private function charges(ServiceRecord $record, Request $request): array
    {
        $record->refresh()->load(['status', 'items', 'payments.receiver:id,name']);

        $resource = ServiceRecordResource::make($record)->resolve($request);

        return array_intersect_key($resource, array_flip(['id', 'number', 'status', 'subtotal', 'tax_total', 'total', 'payable', 'paid_total', 'balance', 'items', 'payments']));
    }
}
