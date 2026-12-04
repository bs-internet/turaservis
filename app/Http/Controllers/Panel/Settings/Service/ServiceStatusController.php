<?php

declare(strict_types=1);

namespace App\Http\Controllers\Panel\Settings\Service;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\Settings\Service\UpdateServiceStatusRequest;
use App\Models\ServiceStatus;
use App\Models\User;
use App\Services\Panel\Settings\Service\ServiceStatusService;
use App\Support\Service\ServiceStatusRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Servis Tanımları → Servis Durumları: adları, renkleri ve işletmenin ara durumları.
 */
class ServiceStatusController extends Controller
{
    public function index(ServiceStatusRegistry $registry): Response
    {
        $registry->sync();

        return Inertia::render('panel/settings/service/statuses', [
            'statuses' => ServiceStatus::query()
                ->withCount('serviceRecords')
                ->ordered()
                ->get()
                ->map(fn (ServiceStatus $status): array => [
                    'id' => $status->id,
                    'code' => $status->code,
                    'name' => $status->name,
                    'color' => $status->color,
                    'source' => $status->source,
                    'available' => $registry->has($status->code),
                    // Ara durum ancak hiç kullanılmamışsa silinir.
                    'deletable' => $status->source === ServiceStatusRegistry::CUSTOM && $status->service_records_count === 0,
                    'service_records_count' => $status->service_records_count,
                ]),
            'colors' => UpdateServiceStatusRequest::COLORS,
        ]);
    }

    public function store(UpdateServiceStatusRequest $request, ServiceStatusService $service): RedirectResponse
    {
        /** @var array{name: string, color: string} $data */
        $data = $request->validated();
        /** @var User $causer */
        $causer = $request->user();

        $service->createStatus($data, $causer);

        return back()->with('toast', ['type' => 'success', 'message' => 'Durum eklendi.']);
    }

    public function destroy(Request $request, ServiceStatus $status, ServiceStatusService $service): RedirectResponse
    {
        /** @var User $causer */
        $causer = $request->user();

        $service->deleteStatus($status, $causer);

        return back()->with('toast', ['type' => 'success', 'message' => 'Durum silindi.']);
    }

    public function update(UpdateServiceStatusRequest $request, ServiceStatus $status, ServiceStatusService $service): RedirectResponse
    {
        /** @var array{name: string, color: string} $data */
        $data = $request->validated();

        /** @var User $causer */
        $causer = $request->user();

        $service->updateStatus($status, $data, $causer);

        return back()->with('toast', ['type' => 'success', 'message' => 'Durum güncellendi.']);
    }
}
