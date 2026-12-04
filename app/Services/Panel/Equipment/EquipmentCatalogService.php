<?php

declare(strict_types=1);

namespace App\Services\Panel\Equipment;

use App\Enums\Status;
use App\Events\Panel\Equipment\Accessory\AccessoryCreatedEvent;
use App\Events\Panel\Equipment\Accessory\AccessoryDeletedEvent;
use App\Events\Panel\Equipment\Accessory\AccessoryUpdatedEvent;
use App\Events\Panel\Equipment\EquipmentBrand\EquipmentBrandCreatedEvent;
use App\Events\Panel\Equipment\EquipmentBrand\EquipmentBrandDeletedEvent;
use App\Events\Panel\Equipment\EquipmentBrand\EquipmentBrandUpdatedEvent;
use App\Events\Panel\Equipment\EquipmentCategory\EquipmentCategoryCreatedEvent;
use App\Events\Panel\Equipment\EquipmentCategory\EquipmentCategoryDeletedEvent;
use App\Events\Panel\Equipment\EquipmentCategory\EquipmentCategoryUpdatedEvent;
use App\Exceptions\ServiceGuardException;
use App\Models\Accessory;
use App\Models\EquipmentBrand;
use App\Models\EquipmentCategory;
use App\Models\User;
use App\Support\Activity\AttributeChanges;
use App\Support\Service\Accessories;
use Illuminate\Support\Facades\DB;

/**
 * Tanımlar ekranının iş kuralları: cihaz kategorileri, markalar ve servis
 * durumlarının adı / rengi.
 */
class EquipmentCatalogService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function createCategory(array $data, User $causer): EquipmentCategory
    {
        return DB::transaction(function () use ($data, $causer): EquipmentCategory {
            $category = EquipmentCategory::query()->create($data);
            EquipmentCategoryCreatedEvent::dispatch($category, $causer);

            return $category;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateCategory(EquipmentCategory $category, array $data, User $causer): void
    {
        if (($data['parent_id'] ?? null) === $category->id) {
            throw new ServiceGuardException('Kategori kendisinin alt kategorisi olamaz.');
        }

        if (($data['parent_id'] ?? null) !== null && $category->children()->exists()) {
            throw new ServiceGuardException('Alt kategorisi olan kategori başka bir kategorinin altına taşınamaz.');
        }

        DB::transaction(function () use ($category, $data, $causer): void {
            $category->fill($data);

            if ($category->isDirty()) {
                $changes = AttributeChanges::pending($category);
                $category->save();
                EquipmentCategoryUpdatedEvent::dispatch($category, $causer, $changes);
            }
        });
    }

    public function deleteCategory(EquipmentCategory $category, User $causer): void
    {
        if ($category->children()->exists()) {
            throw new ServiceGuardException('Alt kategorisi olan kategori silinemez.');
        }

        if ($category->equipment()->withTrashed()->exists()) {
            throw new ServiceGuardException('Bu kategoride cihaz kaydı var; silmek yerine pasifleştirin.');
        }

        DB::transaction(function () use ($category, $causer): void {
            $category->delete();
            EquipmentCategoryDeletedEvent::dispatch($category, $causer);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createBrand(array $data, User $causer): EquipmentBrand
    {
        return DB::transaction(function () use ($data, $causer): EquipmentBrand {
            $brand = EquipmentBrand::query()->create($data);
            EquipmentBrandCreatedEvent::dispatch($brand, $causer);

            return $brand;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateBrand(EquipmentBrand $brand, array $data, User $causer): void
    {
        DB::transaction(function () use ($brand, $data, $causer): void {
            $brand->fill($data);

            if ($brand->isDirty()) {
                $changes = AttributeChanges::pending($brand);
                $brand->save();
                EquipmentBrandUpdatedEvent::dispatch($brand, $causer, $changes);
            }
        });
    }

    public function deleteBrand(EquipmentBrand $brand, User $causer): void
    {
        if ($brand->equipment()->withTrashed()->exists()) {
            throw new ServiceGuardException('Bu markada cihaz kaydı var; silmek yerine pasifleştirin.');
        }

        DB::transaction(function () use ($brand, $causer): void {
            $brand->delete();
            EquipmentBrandDeletedEvent::dispatch($brand, $causer);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createAccessory(array $data, User $causer): Accessory
    {
        return DB::transaction(function () use ($data, $causer): Accessory {
            $accessory = Accessory::query()->create($data);
            AccessoryCreatedEvent::dispatch($accessory, $causer);

            return $accessory;
        });
    }

    /**
     * Ad değişince geçmiş kayıtlar eski adı korur (kayıtta ad saklanır).
     *
     * @param  array<string, mixed>  $data
     */
    public function updateAccessory(Accessory $accessory, array $data, User $causer): void
    {
        DB::transaction(function () use ($accessory, $data, $causer): void {
            $accessory->fill($data);

            if ($accessory->isDirty()) {
                $changes = AttributeChanges::pending($accessory);
                $accessory->save();
                AccessoryUpdatedEvent::dispatch($accessory, $causer, $changes);
            }
        });
    }

    /** Silinen aksesuar öneriden kalkar; geçmiş kayıtlardaki ad durur. */
    public function deleteAccessory(Accessory $accessory, User $causer): void
    {
        DB::transaction(function () use ($accessory, $causer): void {
            $accessory->delete();
            AccessoryDeletedEvent::dispatch($accessory, $causer);
        });
    }

    /**
     * Servis kaydında yazılan aksesuarlardan listede olmayanları ekler
     * (büyük/küçük harf farkı gözetilmez). Pasif ya da silinmiş bir aksesuar
     * yeniden eklenmez: kullanıcı onu bilerek kaldırmıştır.
     *
     * @param  list<string>|null  $names
     */
    public function rememberAccessories(?array $names, User $causer): void
    {
        if ($names === null || $names === []) {
            return;
        }

        $known = Accessory::withTrashed()->pluck('name')
            ->mapWithKeys(fn (string $name): array => [Accessories::fold($name) => true]);

        foreach ($names as $name) {
            if ($known->has(Accessories::fold($name))) {
                continue;
            }

            $this->createAccessory(['name' => $name, 'status' => Status::Active->value], $causer);
            $known->put(Accessories::fold($name), true);
        }
    }
}
