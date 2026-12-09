<?php

declare(strict_types=1);

namespace App\Services\Panel\Equipment;

use App\Events\Panel\Equipment\EquipmentCreatedEvent;
use App\Events\Panel\Equipment\EquipmentDeletedEvent;
use App\Events\Panel\Equipment\EquipmentUpdatedEvent;
use App\Exceptions\ServiceGuardException;
use App\Models\Equipment;
use App\Models\ServiceRecord;
use App\Models\User;
use App\Support\Activity\AttributeChanges;
use App\Support\CustomFields\CustomFieldRegistry;
use App\Support\CustomFields\CustomFields;
use Closure;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class EquipmentService
{
    /**
     * @param  array{q?: string, category?: string, brand?: string}  $filters
     * @return LengthAwarePaginator<int, Equipment>
     */
    public function paginate(array $filters, ?Closure $extend = null): LengthAwarePaginator
    {
        return Equipment::query()
            ->when($extend !== null, fn ($query) => $extend($query))
            ->with(['customer:id,title,type', 'category.parent:id,name', 'brand:id,name'])
            ->withCount('serviceRecords')
            // Listede "Servis" sütunu: tek kayıt varsa doğrudan ona gidilir.
            ->addSelect(['latest_service_id' => ServiceRecord::query()
                ->select('id')
                ->whereColumn('service_records.equipment_id', 'equipment.id')
                ->latest('received_at')
                ->limit(1)])
            ->search($filters['q'] ?? null)
            ->when($filters['category'] ?? null, fn ($query, string $id) => $query->where('equipment_category_id', $id))
            ->when($filters['brand'] ?? null, fn ($query, string $id) => $query->where('equipment_brand_id', $id))
            ->latest()
            ->paginate(25)
            ->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $causer): Equipment
    {
        return DB::transaction(function () use ($data, $causer): Equipment {
            $equipment = Equipment::query()->create($data);
            CustomFields::save(CustomFieldRegistry::EQUIPMENT, $equipment->id, $data['custom_fields'] ?? null, $equipment->equipment_category_id);

            EquipmentCreatedEvent::dispatch($equipment, $causer, $data);

            return $equipment;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Equipment $equipment, array $data, User $causer): Equipment
    {
        // Sahip yalnız servis kabulündeki devirle değişir (olaylı, kayıtlı);
        // cihaz düzenleme isteğindeki `account_id` yok sayılır.
        unset($data['account_id']);

        return DB::transaction(function () use ($equipment, $data, $causer): Equipment {
            $equipment->fill($data);
            $changes = AttributeChanges::pending($equipment);
            $equipment->save();
            $changes = [...$changes, ...CustomFields::save(CustomFieldRegistry::EQUIPMENT, $equipment->id, $data['custom_fields'] ?? null, $equipment->equipment_category_id)];

            // Kart değişmese de modül alanı geldiyse modüle haber verilir.
            if ($changes !== [] || ! empty($data['extensions'])) {
                EquipmentUpdatedEvent::dispatch($equipment, $causer, $data, $changes);
            }

            return $equipment;
        });
    }

    public function delete(Equipment $equipment, User $causer): void
    {
        if ($equipment->serviceRecords()->withTrashed()->exists()) {
            throw new ServiceGuardException('Servis kaydı olan cihaz silinemez.');
        }

        DB::transaction(function () use ($equipment, $causer): void {
            $equipment->delete();

            EquipmentDeletedEvent::dispatch($equipment, $causer);
        });
    }
}
