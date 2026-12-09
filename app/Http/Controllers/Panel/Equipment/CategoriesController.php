<?php

declare(strict_types=1);

namespace App\Http\Controllers\Panel\Equipment;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\Equipment\SaveEquipmentCategoryRequest;
use App\Models\EquipmentCategory;
use App\Models\User;
use App\Services\Panel\Equipment\EquipmentCatalogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Cihazlar → Kategoriler: iki seviyeli cihaz kategorileri.
 */
class CategoriesController extends Controller
{
    public function index(): Response
    {
        $categories = EquipmentCategory::query()
            ->withCount('equipment')
            ->ordered()
            ->orderBy('name')
            ->get();

        // Üst kategori, altında çocukları: tek seviyeli ağaç.
        $tree = $categories->whereNull('parent_id')->map(fn (EquipmentCategory $parent): array => [
            ...$this->category($parent),
            'children' => $categories->where('parent_id', $parent->id)
                ->map(fn (EquipmentCategory $child): array => $this->category($child))
                ->values()
                ->all(),
        ])->values();

        return Inertia::render('panel/equipment/categories', [
            'categories' => $tree,
        ]);
    }

    public function store(SaveEquipmentCategoryRequest $request, EquipmentCatalogService $service): RedirectResponse
    {
        $service->createCategory($request->validated(), $this->causer($request));

        return back()->with('toast', ['type' => 'success', 'message' => 'Kategori eklendi.']);
    }

    public function update(SaveEquipmentCategoryRequest $request, EquipmentCategory $category, EquipmentCatalogService $service): RedirectResponse
    {
        $service->updateCategory($category, $request->validated(), $this->causer($request));

        return back()->with('toast', ['type' => 'success', 'message' => 'Kategori güncellendi.']);
    }

    public function destroy(Request $request, EquipmentCategory $category, EquipmentCatalogService $service): RedirectResponse
    {
        $service->deleteCategory($category, $this->causer($request));

        return back()->with('toast', ['type' => 'success', 'message' => 'Kategori silindi.']);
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
            'equipment_count' => $category->equipment_count,
        ];
    }

    private function causer(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
