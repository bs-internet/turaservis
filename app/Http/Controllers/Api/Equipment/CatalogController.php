<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Equipment;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\Panel\Equipment\SaveAccessoryRequest;
use App\Http\Requests\Panel\Equipment\SaveEquipmentBrandRequest;
use App\Http\Requests\Panel\Equipment\SaveEquipmentCategoryRequest;
use App\Models\Accessory;
use App\Models\EquipmentBrand;
use App\Models\EquipmentCategory;
use App\Services\Panel\Equipment\EquipmentCatalogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Cihaz kataloğu: kategoriler (tek seviyeli ağaç), markalar ve aksesuarlar.
 */
class CatalogController extends ApiController
{
    public function __construct(private readonly EquipmentCatalogService $service) {}

    /** Kategoriler: üst kategoriler, altında `children`. */
    public function categories(): JsonResponse
    {
        $categories = EquipmentCategory::query()->withCount('equipment')->ordered()->orderBy('name')->get();

        return $this->data($categories->whereNull('parent_id')->map(fn (EquipmentCategory $parent): array => [
            ...$this->category($parent),
            'children' => $categories->where('parent_id', $parent->id)
                ->map(fn (EquipmentCategory $child): array => $this->category($child))
                ->values()
                ->all(),
        ])->values()->all());
    }

    public function storeCategory(SaveEquipmentCategoryRequest $request): JsonResponse
    {
        $category = $this->service->createCategory($request->validated(), $this->causer($request));

        return $this->done('Kategori eklendi.', $this->category($category->loadCount('equipment')), 201);
    }

    public function updateCategory(SaveEquipmentCategoryRequest $request, EquipmentCategory $category): JsonResponse
    {
        $this->service->updateCategory($category, $request->validated(), $this->causer($request));

        return $this->done('Kategori güncellendi.', $this->category($category->refresh()->loadCount('equipment')));
    }

    public function destroyCategory(Request $request, EquipmentCategory $category): JsonResponse
    {
        $this->service->deleteCategory($category, $this->causer($request));

        return $this->done('Kategori silindi.');
    }

    public function brands(): JsonResponse
    {
        return $this->data(EquipmentBrand::query()->withCount('equipment')->orderBy('name')->get()
            ->map(fn (EquipmentBrand $brand): array => $this->brand($brand))->values()->all());
    }

    public function storeBrand(SaveEquipmentBrandRequest $request): JsonResponse
    {
        $brand = $this->service->createBrand($request->validated(), $this->causer($request));

        return $this->done('Marka eklendi.', $this->brand($brand->loadCount('equipment')), 201);
    }

    public function updateBrand(SaveEquipmentBrandRequest $request, EquipmentBrand $brand): JsonResponse
    {
        $this->service->updateBrand($brand, $request->validated(), $this->causer($request));

        return $this->done('Marka güncellendi.', $this->brand($brand->refresh()->loadCount('equipment')));
    }

    public function destroyBrand(Request $request, EquipmentBrand $brand): JsonResponse
    {
        $this->service->deleteBrand($brand, $this->causer($request));

        return $this->done('Marka silindi.');
    }

    public function accessories(): JsonResponse
    {
        return $this->data(Accessory::query()->ordered()->orderBy('name')->get()
            ->map(fn (Accessory $accessory): array => $this->accessory($accessory))->values()->all());
    }

    public function storeAccessory(SaveAccessoryRequest $request): JsonResponse
    {
        $accessory = $this->service->createAccessory($request->validated(), $this->causer($request));

        return $this->done('Aksesuar eklendi.', $this->accessory($accessory), 201);
    }

    public function updateAccessory(SaveAccessoryRequest $request, Accessory $accessory): JsonResponse
    {
        $this->service->updateAccessory($accessory, $request->validated(), $this->causer($request));

        return $this->done('Aksesuar güncellendi.', $this->accessory($accessory->refresh()));
    }

    public function destroyAccessory(Request $request, Accessory $accessory): JsonResponse
    {
        $this->service->deleteAccessory($accessory, $this->causer($request));

        return $this->done('Aksesuar silindi.');
    }

    /**
     * @return array<string, mixed>
     */
    private function category(EquipmentCategory $category): array
    {
        return [
            'id' => $category->id,
            'parent_id' => $category->parent_id,
            'name' => $category->name,
            'status' => $category->status->value,
            'sort_order' => $category->sort_order,
            'equipment_count' => (int) $category->equipment_count,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function brand(EquipmentBrand $brand): array
    {
        return [
            'id' => $brand->id,
            'name' => $brand->name,
            'status' => $brand->status->value,
            'sort_order' => $brand->sort_order,
            'equipment_count' => (int) $brand->equipment_count,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function accessory(Accessory $accessory): array
    {
        return [
            'id' => $accessory->id,
            'name' => $accessory->name,
            'status' => $accessory->status->value,
            'sort_order' => $accessory->sort_order,
        ];
    }
}
