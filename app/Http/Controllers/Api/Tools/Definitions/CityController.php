<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Tools\Definitions;

use App\Enums\Status;
use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Panel\Tools\Definitions\SaveCityRequest;
use App\Http\Resources\Panel\Tools\Definitions\CityResource;
use App\Models\City;
use App\Models\Country;
use App\Services\Panel\Tools\Definitions\CityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Tanımlamalar → İl. Kayıtlar pasif oluşturulur; durum `/status` ile
 * değiştirilir (aç / kapa). Varsayılan seçili kayıt pasifleştirilemez ve
 * silinemez; alt kaydı olan silinemez (DefinitionGuard).
 */
class CityController extends ApiController
{
    public function index(Request $request, Country $country): JsonResponse
    {
        $items = City::query()
            ->whereBelongsTo($country)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(100);

        return $this->paginated($items, CityResource::class, $request);
    }

    public function deleted(Request $request, Country $country): JsonResponse
    {
        $items = City::query()
            ->onlyTrashed()
            ->whereBelongsTo($country)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(100);

        return $this->paginated($items, CityResource::class, $request);
    }

    public function store(SaveCityRequest $request, Country $country, CityService $service): JsonResponse
    {
        $model = $service->create($request->validated(), $this->causer($request));

        return $this->done('İl oluşturuldu.', CityResource::make($model)->resolve($request), 201);
    }

    public function update(SaveCityRequest $request, Country $country, City $city, CityService $service): JsonResponse
    {
        abort_unless($city->country_id === $country->id, 404);

        $service->update($city, $request->validated(), $this->causer($request));

        return $this->done('İl güncellendi.', CityResource::make($city->refresh())->resolve($request));
    }

    /** Aktifse pasifleştirir, pasifse aktifleştirir. */
    public function status(Request $request, Country $country, City $city, CityService $service): JsonResponse
    {
        abort_unless($city->country_id === $country->id, 404);

        $wasActive = $city->status === Status::Active;

        $wasActive
            ? $service->deactivate($city, $this->causer($request))
            : $service->activate($city, $this->causer($request));

        return $this->done($wasActive ? 'İl pasifleştirildi.' : 'İl aktifleştirildi.', CityResource::make($city->refresh())->resolve($request));
    }

    public function destroy(Request $request, Country $country, City $city, CityService $service): JsonResponse
    {
        abort_unless($city->country_id === $country->id, 404);

        $service->delete($city, $this->causer($request));

        return $this->done('İl silindi.');
    }

    public function restore(Request $request, Country $country, string $city, CityService $service): JsonResponse
    {
        $model = City::onlyTrashed()
            ->whereBelongsTo($country)->findOrFail($city);

        $service->restore($model, $this->causer($request));

        return $this->done('İl geri alındı.', CityResource::make($model->refresh())->resolve($request));
    }

    public function forceDelete(Request $request, Country $country, string $city, CityService $service): JsonResponse
    {
        $model = City::onlyTrashed()
            ->whereBelongsTo($country)->findOrFail($city);

        $service->forceDelete($model, $this->causer($request));

        return $this->done('İl tamamen silindi.');
    }
}
