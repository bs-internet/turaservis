<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Tools\Definitions;

use App\Enums\Status;
use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Panel\Tools\Definitions\SaveDistrictRequest;
use App\Http\Resources\Panel\Tools\Definitions\DistrictResource;
use App\Models\City;
use App\Models\Country;
use App\Models\District;
use App\Services\Panel\Tools\Definitions\DistrictService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Tanımlamalar → İlçe. Kayıtlar pasif oluşturulur; durum `/status` ile
 * değiştirilir (aç / kapa). Varsayılan seçili kayıt pasifleştirilemez ve
 * silinemez; alt kaydı olan silinemez (DefinitionGuard).
 */
class DistrictController extends ApiController
{
    public function index(Request $request, Country $country, City $city): JsonResponse
    {
        abort_unless($city->country_id === $country->id, 404);

        $items = District::query()
            ->whereBelongsTo($city)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(200);

        return $this->paginated($items, DistrictResource::class, $request);
    }

    public function deleted(Request $request, Country $country, City $city): JsonResponse
    {
        abort_unless($city->country_id === $country->id, 404);

        $items = District::query()
            ->onlyTrashed()
            ->whereBelongsTo($city)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(200);

        return $this->paginated($items, DistrictResource::class, $request);
    }

    public function store(SaveDistrictRequest $request, Country $country, City $city, DistrictService $service): JsonResponse
    {
        abort_unless($city->country_id === $country->id, 404);

        $model = $service->create($request->validated(), $this->causer($request));

        return $this->done('İlçe oluşturuldu.', DistrictResource::make($model)->resolve($request), 201);
    }

    public function update(SaveDistrictRequest $request, Country $country, City $city, District $district, DistrictService $service): JsonResponse
    {
        abort_unless($city->country_id === $country->id && $district->city_id === $city->id, 404);

        $service->update($district, $request->validated(), $this->causer($request));

        return $this->done('İlçe güncellendi.', DistrictResource::make($district->refresh())->resolve($request));
    }

    /** Aktifse pasifleştirir, pasifse aktifleştirir. */
    public function status(Request $request, Country $country, City $city, District $district, DistrictService $service): JsonResponse
    {
        abort_unless($city->country_id === $country->id && $district->city_id === $city->id, 404);

        $wasActive = $district->status === Status::Active;

        $wasActive
            ? $service->deactivate($district, $this->causer($request))
            : $service->activate($district, $this->causer($request));

        return $this->done($wasActive ? 'İlçe pasifleştirildi.' : 'İlçe aktifleştirildi.', DistrictResource::make($district->refresh())->resolve($request));
    }

    public function destroy(Request $request, Country $country, City $city, District $district, DistrictService $service): JsonResponse
    {
        abort_unless($city->country_id === $country->id && $district->city_id === $city->id, 404);

        $service->delete($district, $this->causer($request));

        return $this->done('İlçe silindi.');
    }

    public function restore(Request $request, Country $country, City $city, string $district, DistrictService $service): JsonResponse
    {
        abort_unless($city->country_id === $country->id, 404);

        $model = District::onlyTrashed()
            ->whereBelongsTo($city)->findOrFail($district);

        $service->restore($model, $this->causer($request));

        return $this->done('İlçe geri alındı.', DistrictResource::make($model->refresh())->resolve($request));
    }

    public function forceDelete(Request $request, Country $country, City $city, string $district, DistrictService $service): JsonResponse
    {
        abort_unless($city->country_id === $country->id, 404);

        $model = District::onlyTrashed()
            ->whereBelongsTo($city)->findOrFail($district);

        $service->forceDelete($model, $this->causer($request));

        return $this->done('İlçe tamamen silindi.');
    }
}
