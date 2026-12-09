<?php

declare(strict_types=1);

namespace App\Http\Controllers\Panel\Equipment;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\Equipment\SaveEquipmentBrandRequest;
use App\Models\EquipmentBrand;
use App\Models\User;
use App\Services\Panel\Equipment\EquipmentCatalogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Cihazlar → Markalar.
 */
class BrandsController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('panel/equipment/brands', [
            'brands' => EquipmentBrand::query()
                ->withCount('equipment')
                ->orderBy('name')
                ->get()
                ->map(fn (EquipmentBrand $brand): array => [
                    'id' => $brand->id,
                    'name' => $brand->name,
                    'status' => $brand->status->value,
                    'sort_order' => $brand->sort_order,
                    'equipment_count' => $brand->equipment_count,
                ]),
        ]);
    }

    public function store(SaveEquipmentBrandRequest $request, EquipmentCatalogService $service): RedirectResponse
    {
        $service->createBrand($request->validated(), $this->causer($request));

        return back()->with('toast', ['type' => 'success', 'message' => 'Marka eklendi.']);
    }

    public function update(SaveEquipmentBrandRequest $request, EquipmentBrand $brand, EquipmentCatalogService $service): RedirectResponse
    {
        $service->updateBrand($brand, $request->validated(), $this->causer($request));

        return back()->with('toast', ['type' => 'success', 'message' => 'Marka güncellendi.']);
    }

    public function destroy(Request $request, EquipmentBrand $brand, EquipmentCatalogService $service): RedirectResponse
    {
        $service->deleteBrand($brand, $this->causer($request));

        return back()->with('toast', ['type' => 'success', 'message' => 'Marka silindi.']);
    }

    private function causer(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
