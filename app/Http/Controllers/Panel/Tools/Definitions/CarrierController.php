<?php

declare(strict_types=1);

namespace App\Http\Controllers\Panel\Tools\Definitions;

use App\Enums\Status;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\Tools\Definitions\SaveCarrierRequest;
use App\Http\Resources\PaginatedResource;
use App\Http\Resources\Panel\Tools\Definitions\CarrierResource;
use App\Models\Carrier;
use App\Services\Panel\Tools\Definitions\CarrierService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CarrierController extends Controller
{
    public function index(Request $request): Response
    {
        $carriers = Carrier::query()
            ->ordered()
            ->orderBy('name')
            ->paginate(50);

        return Inertia::render('panel/tools/definitions/carrier/index', [
            'carriers' => PaginatedResource::make($carriers, CarrierResource::class, $request),
        ]);
    }

    public function deleted(Request $request): Response
    {
        $carriers = Carrier::query()
            ->onlyTrashed()
            ->orderBy('name')
            ->paginate(50);

        return Inertia::render('panel/tools/definitions/carrier/deleted', [
            'carriers' => PaginatedResource::make($carriers, CarrierResource::class, $request),
        ]);
    }

    public function store(SaveCarrierRequest $request, CarrierService $service): RedirectResponse
    {
        $carrier = $service->create($request->validated(), $request->user());

        return back()
            ->with('toast', ['type' => 'success', 'message' => __("{$carrier->name} kargo firması oluşturuldu.")]);
    }

    public function update(SaveCarrierRequest $request, Carrier $carrier, CarrierService $service): RedirectResponse
    {
        $service->update($carrier, $request->validated(), $request->user());

        return back()
            ->with('toast', ['type' => 'success', 'message' => __("{$carrier->name} kargo firması güncellendi.")]);
    }

    public function destroy(Request $request, Carrier $carrier, CarrierService $service): RedirectResponse
    {
        $name = $carrier->name;

        $service->delete($carrier, $request->user());

        return back()
            ->with('toast', ['type' => 'success', 'message' => __("{$name} kargo firması silindi.")]);
    }

    public function status(Request $request, Carrier $carrier, CarrierService $service): RedirectResponse
    {
        $wasActive = $carrier->status === Status::Active;
        $wasActive
            ? $service->deactivate($carrier, $request->user())
            : $service->activate($carrier, $request->user());

        $action = $wasActive ? 'pasifleştirildi' : 'aktifleştirildi';

        return back()
            ->with('toast', ['type' => 'success', 'message' => __("{$carrier->name} kargo firması {$action}.")]);
    }

    public function restore(Request $request, string $carrier, CarrierService $service): RedirectResponse
    {
        $model = Carrier::onlyTrashed()->findOrFail($carrier);

        $service->restore($model, $request->user());

        return back()
            ->with('toast', ['type' => 'success', 'message' => __("{$model->name} kargo firması geri alındı.")]);
    }

    public function forceDelete(Request $request, string $carrier, CarrierService $service): RedirectResponse
    {
        $model = Carrier::onlyTrashed()->findOrFail($carrier);

        $name = $model->name;

        $service->forceDelete($model, $request->user());

        return back()
            ->with('toast', ['type' => 'success', 'message' => __("{$name} kargo firması tamamen silindi.")]);
    }
}
