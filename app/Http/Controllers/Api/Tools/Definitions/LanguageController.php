<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Tools\Definitions;

use App\Enums\Status;
use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Panel\Tools\Definitions\SaveLanguageRequest;
use App\Http\Resources\Panel\Tools\Definitions\LanguageResource;
use App\Models\Language;
use App\Models\Setting;
use App\Services\Panel\Tools\Definitions\LanguageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Tanımlamalar → Dil. Kayıtlar pasif oluşturulur; durum `/status` ile
 * değiştirilir (aç / kapa). Varsayılan seçili kayıt pasifleştirilemez ve
 * silinemez; alt kaydı olan silinemez (DefinitionGuard).
 */
class LanguageController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $items = Language::query()
            ->orderBy('sort_order')
            ->orderBy('code')
            ->paginate(50);

        return $this->paginated($items, LanguageResource::class, $request, ['defaults' => ['default_language_code' => Setting::get('default_language_code')]]);
    }

    public function deleted(Request $request): JsonResponse
    {
        $items = Language::query()
            ->onlyTrashed()
            ->orderBy('sort_order')
            ->orderBy('code')
            ->paginate(50);

        return $this->paginated($items, LanguageResource::class, $request);
    }

    public function store(SaveLanguageRequest $request, LanguageService $service): JsonResponse
    {
        $model = $service->create($request->validated(), $this->causer($request));

        return $this->done('Dil oluşturuldu.', LanguageResource::make($model)->resolve($request), 201);
    }

    public function update(SaveLanguageRequest $request, Language $language, LanguageService $service): JsonResponse
    {
        $service->update($language, $request->validated(), $this->causer($request));

        return $this->done('Dil güncellendi.', LanguageResource::make($language->refresh())->resolve($request));
    }

    /** Aktifse pasifleştirir, pasifse aktifleştirir. */
    public function status(Request $request, Language $language, LanguageService $service): JsonResponse
    {
        $wasActive = $language->status === Status::Active;

        $wasActive
            ? $service->deactivate($language, $this->causer($request))
            : $service->activate($language, $this->causer($request));

        return $this->done($wasActive ? 'Dil pasifleştirildi.' : 'Dil aktifleştirildi.', LanguageResource::make($language->refresh())->resolve($request));
    }

    public function destroy(Request $request, Language $language, LanguageService $service): JsonResponse
    {
        $service->delete($language, $this->causer($request));

        return $this->done('Dil silindi.');
    }

    public function restore(Request $request, string $language, LanguageService $service): JsonResponse
    {
        $model = Language::onlyTrashed()->findOrFail($language);

        $service->restore($model, $this->causer($request));

        return $this->done('Dil geri alındı.', LanguageResource::make($model->refresh())->resolve($request));
    }

    public function forceDelete(Request $request, string $language, LanguageService $service): JsonResponse
    {
        $model = Language::onlyTrashed()->findOrFail($language);

        $service->forceDelete($model, $this->causer($request));

        return $this->done('Dil tamamen silindi.');
    }
}
