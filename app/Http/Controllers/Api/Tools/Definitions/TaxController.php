<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Tools\Definitions;

use App\Enums\Status;
use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Panel\Tools\Definitions\SaveTaxRequest;
use App\Http\Resources\Panel\Tools\Definitions\TaxResource;
use App\Models\Setting;
use App\Models\Tax;
use App\Services\Panel\Tools\Definitions\TaxService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Tanımlamalar → Vergi oranı. Kayıtlar pasif oluşturulur; durum `/status` ile
 * değiştirilir (aç / kapa). Varsayılan seçili kayıt pasifleştirilemez ve
 * silinemez; alt kaydı olan silinemez (DefinitionGuard).
 */
class TaxController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $items = Tax::query()
            ->orderBy('name')
            ->paginate(50);

        return $this->paginated($items, TaxResource::class, $request, ['defaults' => ['default_tax_id' => Setting::get('default_tax_id')]]);
    }

    public function deleted(Request $request): JsonResponse
    {
        $items = Tax::query()
            ->onlyTrashed()
            ->orderBy('name')
            ->paginate(50);

        return $this->paginated($items, TaxResource::class, $request);
    }

    public function store(SaveTaxRequest $request, TaxService $service): JsonResponse
    {
        $model = $service->create($request->validated(), $this->causer($request));

        return $this->done('Vergi oranı oluşturuldu.', TaxResource::make($model)->resolve($request), 201);
    }

    public function update(SaveTaxRequest $request, Tax $tax, TaxService $service): JsonResponse
    {
        $service->update($tax, $request->validated(), $this->causer($request));

        return $this->done('Vergi oranı güncellendi.', TaxResource::make($tax->refresh())->resolve($request));
    }

    /** Aktifse pasifleştirir, pasifse aktifleştirir. */
    public function status(Request $request, Tax $tax, TaxService $service): JsonResponse
    {
        $wasActive = $tax->status === Status::Active;

        $wasActive
            ? $service->deactivate($tax, $this->causer($request))
            : $service->activate($tax, $this->causer($request));

        return $this->done($wasActive ? 'Vergi oranı pasifleştirildi.' : 'Vergi oranı aktifleştirildi.', TaxResource::make($tax->refresh())->resolve($request));
    }

    public function destroy(Request $request, Tax $tax, TaxService $service): JsonResponse
    {
        $service->delete($tax, $this->causer($request));

        return $this->done('Vergi oranı silindi.');
    }

    public function restore(Request $request, string $tax, TaxService $service): JsonResponse
    {
        $model = Tax::onlyTrashed()->findOrFail($tax);

        $service->restore($model, $this->causer($request));

        return $this->done('Vergi oranı geri alındı.', TaxResource::make($model->refresh())->resolve($request));
    }

    public function forceDelete(Request $request, string $tax, TaxService $service): JsonResponse
    {
        $model = Tax::onlyTrashed()->findOrFail($tax);

        $service->forceDelete($model, $this->causer($request));

        return $this->done('Vergi oranı tamamen silindi.');
    }
}
