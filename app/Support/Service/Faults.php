<?php

declare(strict_types=1);

namespace App\Support\Service;

use App\Models\EquipmentCategory;
use App\Models\FaultDefinition;

/**
 * Kabul formunda seçilen tanımlı arızalar ve hasarlar (`kind`). Kategorili arıza o kategorinin ve
 * alt kategorilerinin cihazlarında, kategorisiz arıza her cihazda önerilir;
 * süzme ön yüzde yapılır (`category_ids`).
 */
final class Faults
{
    /**
     * @return list<array{name: string, category_ids: list<string>|null}>
     */
    public static function options(string $kind = FaultDefinition::FAULT): array
    {
        $children = EquipmentCategory::query()
            ->whereNotNull('parent_id')
            ->get(['id', 'parent_id'])
            ->groupBy('parent_id')
            ->map(fn ($rows) => $rows->pluck('id')->all());

        return FaultDefinition::query()
            ->where('kind', $kind)
            ->active()
            ->ordered()
            ->orderBy('name')
            ->get(['name', 'equipment_category_id'])
            ->map(fn (FaultDefinition $fault): array => [
                'name' => $fault->name,
                // null: her cihazda; aksi hâlde kategori ve alt kategorileri.
                'category_ids' => $fault->equipment_category_id === null
                    ? null
                    : [$fault->equipment_category_id, ...($children[$fault->equipment_category_id] ?? [])],
            ])
            ->values()
            ->all();
    }

    /**
     * Fiş / takip satırı: "Ekran kırık, Şarj olmuyor".
     *
     * @param  list<string>|null  $faults
     */
    public static function line(?array $faults): ?string
    {
        return $faults === null || $faults === [] ? null : implode(', ', $faults);
    }
}
