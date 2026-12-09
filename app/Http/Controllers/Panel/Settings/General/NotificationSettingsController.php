<?php

declare(strict_types=1);

namespace App\Http\Controllers\Panel\Settings\General;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\Settings\General\UpdateNotificationSettingsRequest;
use App\Services\Panel\Settings\General\SettingsService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Genel Ayarlar → Müşteri Bildirimleri. Boş değer açık sayılır.
 */
class NotificationSettingsController extends Controller
{
    public function edit(SettingsService $service): Response
    {
        $settings = $service->all();

        return Inertia::render('panel/settings/general/notifications', [
            'settings' => [
                'notify_service_received' => $settings['notify_service_received'] ?? null,
                'notify_service_ready' => $settings['notify_service_ready'] ?? null,
                'notify_service_delivered' => $settings['notify_service_delivered'] ?? null,
            ],
        ]);
    }

    public function update(UpdateNotificationSettingsRequest $request, SettingsService $service): RedirectResponse
    {
        $service->update($request->validated(), $request->user());

        return back()->with('toast', ['type' => 'success', 'message' => __('Bildirim ayarları güncellendi.')]);
    }
}
