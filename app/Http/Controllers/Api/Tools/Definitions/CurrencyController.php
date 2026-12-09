<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Tools\Definitions;

use App\Enums\Status;
use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Panel\Tools\Definitions\SaveCurrencyRequest;
use App\Http\Resources\Panel\Tools\Definitions\CurrencyResource;
use App\Models\Currency;
use App\Models\Setting;
use App\Services\Panel\Tools\Definitions\CurrencyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Tanımlamalar → Para birimi. Kayıtlar pasif oluşturulur; durum `/status` ile
 * değiştirilir (aç / kapa). Varsayılan seçili kayıt pasifleştirilemez ve
 * silinemez; alt kaydı olan silinemez (DefinitionGuard).
 */
class CurrencyController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $items = Currency::query()
            ->orderBy('sort_order')
            ->orderBy('code')
            ->paginate(50);

        return $this->paginated($items, CurrencyResource::class, $request, ['defaults' => ['default_currency_id' => Setting::get('default_currency_id')]]);
    }

    public function deleted(Request $request): JsonResponse
    {
        $items = Currency::query()
            ->onlyTrashed()
            ->orderBy('sort_order')
            ->orderBy('code')
            ->paginate(50);

        return $this->paginated($items, CurrencyResource::class, $request);
    }

    public function store(SaveCurrencyRequest $request, CurrencyService $service): JsonResponse
    {
        $model = $service->create($request->validated(), $this->causer($request));

        return $this->done('Para birimi oluşturuldu.', CurrencyResource::make($model)->resolve($request), 201);
    }

    public function update(SaveCurrencyRequest $request, Currency $currency, CurrencyService $service): JsonResponse
    {
        $service->update($currency, $request->validated(), $this->causer($request));

        return $this->done('Para birimi güncellendi.', CurrencyResource::make($currency->refresh())->resolve($request));
    }

    /** Aktifse pasifleştirir, pasifse aktifleştirir. */
    public function status(Request $request, Currency $currency, CurrencyService $service): JsonResponse
    {
        $wasActive = $currency->status === Status::Active;

        $wasActive
            ? $service->deactivate($currency, $this->causer($request))
            : $service->activate($currency, $this->causer($request));

        return $this->done($wasActive ? 'Para birimi pasifleştirildi.' : 'Para birimi aktifleştirildi.', CurrencyResource::make($currency->refresh())->resolve($request));
    }

    public function destroy(Request $request, Currency $currency, CurrencyService $service): JsonResponse
    {
        $service->delete($currency, $this->causer($request));

        return $this->done('Para birimi silindi.');
    }

    public function restore(Request $request, string $currency, CurrencyService $service): JsonResponse
    {
        $model = Currency::onlyTrashed()->findOrFail($currency);

        $service->restore($model, $this->causer($request));

        return $this->done('Para birimi geri alındı.', CurrencyResource::make($model->refresh())->resolve($request));
    }

    public function forceDelete(Request $request, string $currency, CurrencyService $service): JsonResponse
    {
        $model = Currency::onlyTrashed()->findOrFail($currency);

        $service->forceDelete($model, $this->causer($request));

        return $this->done('Para birimi tamamen silindi.');
    }
}
