<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Tools\Definitions;

use App\Enums\Status;
use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Panel\Tools\Definitions\SaveCarrierRequest;
use App\Http\Resources\Panel\Tools\Definitions\CarrierResource;
use App\Models\Carrier;
use App\Services\Panel\Tools\Definitions\CarrierService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Tanımlamalar → Kargo firması. Kayıtlar pasif oluşturulur; durum `/status` ile
 * değiştirilir (aç / kapa). Takip bağlantısında `{code}` takip numarasıyla
 * değiştirilir.
 */
class CarrierController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $items = Carrier::query()
            ->ordered()
            ->orderBy('name')
            ->paginate(50);

        return $this->paginated($items, CarrierResource::class, $request);
    }

    public function deleted(Request $request): JsonResponse
    {
        $items = Carrier::query()
            ->onlyTrashed()
            ->orderBy('name')
            ->paginate(50);

        return $this->paginated($items, CarrierResource::class, $request);
    }

    public function store(SaveCarrierRequest $request, CarrierService $service): JsonResponse
    {
        $model = $service->create($request->validated(), $this->causer($request));

        return $this->done('Kargo firması oluşturuldu.', CarrierResource::make($model)->resolve($request), 201);
    }

    public function update(SaveCarrierRequest $request, Carrier $carrier, CarrierService $service): JsonResponse
    {
        $service->update($carrier, $request->validated(), $this->causer($request));

        return $this->done('Kargo firması güncellendi.', CarrierResource::make($carrier->refresh())->resolve($request));
    }

    /** Aktifse pasifleştirir, pasifse aktifleştirir. */
    public function status(Request $request, Carrier $carrier, CarrierService $service): JsonResponse
    {
        $wasActive = $carrier->status === Status::Active;

        $wasActive
            ? $service->deactivate($carrier, $this->causer($request))
            : $service->activate($carrier, $this->causer($request));

        return $this->done($wasActive ? 'Kargo firması pasifleştirildi.' : 'Kargo firması aktifleştirildi.', CarrierResource::make($carrier->refresh())->resolve($request));
    }

    public function destroy(Request $request, Carrier $carrier, CarrierService $service): JsonResponse
    {
        $service->delete($carrier, $this->causer($request));

        return $this->done('Kargo firması silindi.');
    }

    public function restore(Request $request, string $carrier, CarrierService $service): JsonResponse
    {
        $model = Carrier::onlyTrashed()->findOrFail($carrier);

        $service->restore($model, $this->causer($request));

        return $this->done('Kargo firması geri alındı.', CarrierResource::make($model->refresh())->resolve($request));
    }

    public function forceDelete(Request $request, string $carrier, CarrierService $service): JsonResponse
    {
        $model = Carrier::onlyTrashed()->findOrFail($carrier);

        $service->forceDelete($model, $this->causer($request));

        return $this->done('Kargo firması tamamen silindi.');
    }
}
