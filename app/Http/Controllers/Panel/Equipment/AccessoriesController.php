<?php

declare(strict_types=1);

namespace App\Http\Controllers\Panel\Equipment;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\Equipment\SaveAccessoryRequest;
use App\Models\Accessory;
use App\Models\User;
use App\Services\Panel\Equipment\EquipmentCatalogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Cihazlar → Aksesuarlar: servis kaydında önerilen aksesuar adları.
 */
class AccessoriesController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('panel/equipment/accessories', [
            'accessories' => Accessory::query()
                ->ordered()
                ->orderBy('name')
                ->get()
                ->map(fn (Accessory $accessory): array => [
                    'id' => $accessory->id,
                    'name' => $accessory->name,
                    'status' => $accessory->status->value,
                    'sort_order' => $accessory->sort_order,
                ]),
        ]);
    }

    public function store(SaveAccessoryRequest $request, EquipmentCatalogService $service): RedirectResponse
    {
        $service->createAccessory($request->validated(), $this->causer($request));

        return back()->with('toast', ['type' => 'success', 'message' => 'Aksesuar eklendi.']);
    }

    public function update(SaveAccessoryRequest $request, Accessory $accessory, EquipmentCatalogService $service): RedirectResponse
    {
        $service->updateAccessory($accessory, $request->validated(), $this->causer($request));

        return back()->with('toast', ['type' => 'success', 'message' => 'Aksesuar güncellendi.']);
    }

    public function destroy(Request $request, Accessory $accessory, EquipmentCatalogService $service): RedirectResponse
    {
        $service->deleteAccessory($accessory, $this->causer($request));

        return back()->with('toast', ['type' => 'success', 'message' => 'Aksesuar silindi.']);
    }

    private function causer(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
