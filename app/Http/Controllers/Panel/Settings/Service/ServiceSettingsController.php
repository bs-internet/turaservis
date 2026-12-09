<?php

declare(strict_types=1);

namespace App\Http\Controllers\Panel\Settings\Service;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\Settings\Service\UpdateServiceSettingsRequest;
use App\Services\Panel\Settings\General\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Genel Ayarlar → Servis Ayarları: servis akışının tercihleri. Modüller
 * sayfaya kendi bölümlerini `settings.service.sections` yuvasıyla ekler;
 * bölümün verisini `settings.service.values` filtresiyle verir
 * (`array, ?User` → `extensions.{modül}`; yuvaya `extensions` prop'u olarak geçer).
 */
class ServiceSettingsController extends Controller
{
    public const KEYS = ['service_number_prefix', 'service_number_year', 'service_number_digits', 'require_diagnosis'];

    public function edit(Request $request, SettingsService $service): Response
    {
        $settings = $service->all();

        return Inertia::render('panel/settings/service/settings', [
            'settings' => collect(self::KEYS)->mapWithKeys(fn (string $key): array => [$key => $settings[$key] ?? null])->all(),
            'extensions' => (object) hooks()->apply('settings.service.values', [], $request->user()),
        ]);
    }

    public function update(UpdateServiceSettingsRequest $request, SettingsService $service): RedirectResponse
    {
        $service->update($request->validated(), $request->user());

        return back()->with('toast', ['type' => 'success', 'message' => __('Servis ayarları güncellendi.')]);
    }
}
