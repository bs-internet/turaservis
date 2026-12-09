<?php

declare(strict_types=1);

namespace App\Support\Service;

use App\Models\EquipmentCategory;
use App\Models\FaultDefinition;
use App\Models\ServiceRecord;

/**
 * Teslim öncesi kontrol (Servis Tanımları → Teslim Öncesi Kontrol): kayıt
 * "Hazır"a geçerken işaretlenen maddeler. Kategorisi olan madde o kategorinin
 * ve alt kategorilerinin cihazlarında, kategorisiz madde her cihazda sorulur.
 * Kayda uyan madde yoksa hiçbir şey sorulmaz.
 */
final class DeliveryChecks
{
    /**
     * Kayda uyan kullanımdaki maddeler, sırasıyla.
     *
     * @return list<string>
     */
    public static function for(ServiceRecord $record): array
    {
        $categoryId = $record->relationLoaded('equipment')
            ? $record->equipment?->equipment_category_id
            : $record->equipment()->value('equipment_category_id');

        // Cihazın kategorisi ve üst kategorisi (kategoriler iki düzey).
        $categories = $categoryId === null ? [] : array_values(array_filter([
            $categoryId,
            EquipmentCategory::query()->whereKey($categoryId)->value('parent_id'),
        ]));

        return FaultDefinition::query()
            ->where('kind', FaultDefinition::CHECK)
            ->active()
            ->where(fn ($query) => $query
                ->whereNull('equipment_category_id')
                ->when($categories !== [], fn ($query) => $query->orWhereIn('equipment_category_id', $categories)))
            ->ordered()
            ->orderBy('name')
            ->pluck('name')
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Kaydın son kontrolü (ekran / API); yoksa null.
     *
     * @return array{items: list<string>, note: string|null, user: string|null, created_at: string|null}|null
     */
    public static function latest(ServiceRecord $record): ?array
    {
        $check = $record->checks()->with('user:id,name')->first();

        return $check === null ? null : [
            'items' => $check->items,
            'note' => $check->note,
            'user' => $check->user?->name,
            'created_at' => $check->created_at?->toIso8601String(),
        ];
    }
}
