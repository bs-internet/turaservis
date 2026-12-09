<?php

declare(strict_types=1);

namespace App\Http\Controllers\Panel\Equipment;

use App\Enums\Status;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\Equipment\QuickCatalogRequest;
use App\Models\EquipmentBrand;
use App\Models\EquipmentCategory;
use App\Models\User;
use App\Services\Panel\Equipment\EquipmentCatalogService;
use Illuminate\Http\JsonResponse;

/**
 * Servis kayıt ve cihaz formlarında "listede yok, ekle": marka / kategori
 * formdan çıkmadan eklenir ve seçilir. Aynı adda kayıt varsa yenisi açılmaz,
 * o döner (pasifse etkinleşir). Kategori üst kategori olarak eklenir.
 */
class QuickCatalogController extends Controller
{
    public function brand(QuickCatalogRequest $request, EquipmentCatalogService $service): JsonResponse
    {
        $name = (string) $request->validated('name');
        $causer = $this->causer($request);

        $brand = EquipmentBrand::query()->get(['id', 'name', 'status'])
            ->first(fn (EquipmentBrand $brand): bool => self::same($brand->name, $name));

        if ($brand === null) {
            $brand = $service->createBrand(['name' => $name, 'status' => Status::Active->value], $causer);
        } elseif ($brand->status !== Status::Active) {
            $service->updateBrand($brand, ['status' => Status::Active->value], $causer);
        }

        return response()->json(['value' => $brand->id, 'label' => $brand->name]);
    }

    public function category(QuickCatalogRequest $request, EquipmentCatalogService $service): JsonResponse
    {
        $name = (string) $request->validated('name');
        $causer = $this->causer($request);

        $category = EquipmentCategory::query()->whereNull('parent_id')->get(['id', 'name', 'status', 'parent_id'])
            ->first(fn (EquipmentCategory $category): bool => self::same($category->name, $name));

        if ($category === null) {
            $category = $service->createCategory(['name' => $name, 'parent_id' => null, 'status' => Status::Active->value], $causer);
        } elseif ($category->status !== Status::Active) {
            $service->updateCategory($category, ['status' => Status::Active->value], $causer);
        }

        return response()->json(['value' => $category->id, 'label' => $category->name]);
    }

    /** Büyük / küçük harf (Türkçe kurallarıyla) farkı aynı ad sayılır. */
    private static function same(string $a, string $b): bool
    {
        return mb_strtolower(str_replace(['I', 'İ'], ['ı', 'i'], $a), 'UTF-8')
            === mb_strtolower(str_replace(['I', 'İ'], ['ı', 'i'], $b), 'UTF-8');
    }

    private function causer(QuickCatalogRequest $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
