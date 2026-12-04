<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Tools\Definitions;

use App\Enums\Status;
use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Panel\Tools\Definitions\SaveCountryRequest;
use App\Http\Resources\Panel\Tools\Definitions\CountryResource;
use App\Models\Country;
use App\Models\Setting;
use App\Services\Panel\Tools\Definitions\CountryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Tanımlamalar → Ülke. Kayıtlar pasif oluşturulur; durum `/status` ile
 * değiştirilir (aç / kapa). Varsayılan seçili kayıt pasifleştirilemez ve
 * silinemez; alt kaydı olan silinemez (DefinitionGuard).
 */
class CountryController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $items = Country::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(50);

        return $this->paginated($items, CountryResource::class, $request, ['defaults' => ['default_country_id' => Setting::get('default_country_id')]]);
    }

    public function deleted(Request $request): JsonResponse
    {
        $items = Country::query()
            ->onlyTrashed()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(50);

        return $this->paginated($items, CountryResource::class, $request);
    }

    public function store(SaveCountryRequest $request, CountryService $service): JsonResponse
    {
        $model = $service->create($request->validated(), $this->causer($request));

        return $this->done('Ülke oluşturuldu.', CountryResource::make($model)->resolve($request), 201);
    }

    public function update(SaveCountryRequest $request, Country $country, CountryService $service): JsonResponse
    {
        $service->update($country, $request->validated(), $this->causer($request));

        return $this->done('Ülke güncellendi.', CountryResource::make($country->refresh())->resolve($request));
    }

    /** Aktifse pasifleştirir, pasifse aktifleştirir. */
    public function status(Request $request, Country $country, CountryService $service): JsonResponse
    {
        $wasActive = $country->status === Status::Active;

        $wasActive
            ? $service->deactivate($country, $this->causer($request))
            : $service->activate($country, $this->causer($request));

        return $this->done($wasActive ? 'Ülke pasifleştirildi.' : 'Ülke aktifleştirildi.', CountryResource::make($country->refresh())->resolve($request));
    }

    public function destroy(Request $request, Country $country, CountryService $service): JsonResponse
    {
        $service->delete($country, $this->causer($request));

        return $this->done('Ülke silindi.');
    }

    public function restore(Request $request, string $country, CountryService $service): JsonResponse
    {
        $model = Country::onlyTrashed()->findOrFail($country);

        $service->restore($model, $this->causer($request));

        return $this->done('Ülke geri alındı.', CountryResource::make($model->refresh())->resolve($request));
    }

    public function forceDelete(Request $request, string $country, CountryService $service): JsonResponse
    {
        $model = Country::onlyTrashed()->findOrFail($country);

        $service->forceDelete($model, $this->causer($request));

        return $this->done('Ülke tamamen silindi.');
    }
}
