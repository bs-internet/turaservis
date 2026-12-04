<?php

declare(strict_types=1);

namespace App\Http\Controllers\Panel\Settings\General;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Panel\Settings\Integrations\IntegrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Genel Ayarlar → Entegrasyonlar: kurulu modüllerin bildirdiği dış
 * servislerin (muhasebe, e-fatura, kargo …) ayarları.
 */
class IntegrationsController extends Controller
{
    public function index(IntegrationService $service): Response
    {
        return Inertia::render('panel/settings/general/integrations', [
            'integrations' => $service->list(),
        ]);
    }

    public function update(Request $request, string $integration, IntegrationService $service): RedirectResponse
    {
        $rules = $service->rules($integration);

        /** @var array{config?: array<string, mixed>} $data */
        $data = $request->validate($rules, [], $service->attributes($integration));

        $saved = $service->save($integration, $data['config'] ?? [], $this->causer($request));

        return back()->with('toast', ['type' => 'success', 'message' => __(':name ayarları kaydedildi.', ['name' => $saved->name])]);
    }

    public function status(Request $request, string $integration, IntegrationService $service): RedirectResponse
    {
        $active = $request->validate(['active' => ['required', 'boolean']])['active'];

        $saved = $service->setActive($integration, (bool) $active, $this->causer($request));

        return back()->with('toast', [
            'type' => 'success',
            'message' => $saved->is_active
                ? __(':name açıldı.', ['name' => $saved->name])
                : __(':name kapatıldı.', ['name' => $saved->name]),
        ]);
    }

    public function test(string $integration, IntegrationService $service): RedirectResponse
    {
        $error = $service->test($integration);

        return back()->with('toast', $error === null
            ? ['type' => 'success', 'message' => __('Bağlantı başarılı.')]
            : ['type' => 'error', 'message' => $error]);
    }

    private function causer(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
