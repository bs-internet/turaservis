<?php

declare(strict_types=1);

namespace App\Http\Controllers\Panel\Settings\General;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\Settings\General\UpdateBusinessSettingsRequest;
use App\Services\Panel\Settings\General\SettingsService;
use App\Support\Branding;
use App\Support\BusinessProfile;
use App\Support\Options\FormOptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Genel Ayarlar → Kurumsal Bilgiler.
 */
class BusinessSettingsController extends Controller
{
    public function edit(Request $request, SettingsService $service): Response
    {
        $settings = $service->all();
        $keys = [...array_keys(BusinessProfile::KEYS), ...BusinessProfile::LOCATION_KEYS, 'receipt_terms'];

        return Inertia::render('panel/settings/general/business', [
            'settings' => collect($keys)->mapWithKeys(fn (string $key): array => [$key => $settings[$key] ?? null])->all(),
            // Firma adı boşsa belgelerde kullanılan ad (panel adı).
            'fallbackName' => Branding::name(),
            'cities' => FormOptions::cities(),
            // İl değişince yalnız bu prop yeniden istenir (partial reload).
            'districts' => FormOptions::districts($request->string('city_id')->toString() ?: ($settings['business_city_id'] ?? null)),
        ]);
    }

    public function update(UpdateBusinessSettingsRequest $request, SettingsService $service): RedirectResponse
    {
        $service->update($request->validated(), $request->user());

        return back()->with('toast', ['type' => 'success', 'message' => __('Kurumsal bilgiler güncellendi.')]);
    }
}
