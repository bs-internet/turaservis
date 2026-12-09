<?php

declare(strict_types=1);

namespace App\Support\Service;

use App\Enums\Status;
use App\Models\PriceItem;
use App\Support\Money;

/**
 * Fiyat listesinin ekrana / API'ye giden biçimi ve kalem formundaki seçici.
 * Fiyatlar kuruş, KDV hariç.
 */
final class PriceList
{
    /**
     * Kalem formunun seçicisi: kullanımdaki kalemler, ad sırasıyla. Seçilince
     * tür, ad, fiyat ve KDV kaleme kopyalanır.
     *
     * @return list<array{value: string, label: string, type: string, name: string, code: string|null, unit_price: int, tax_rate: string}>
     */
    public static function options(): array
    {
        return PriceItem::query()
            ->where('status', Status::Active->value)
            ->ordered()
            ->orderBy('name')
            ->get()
            ->map(fn (PriceItem $item): array => [
                'value' => $item->id,
                'label' => self::label($item),
                'type' => $item->type->value,
                'name' => $item->name,
                'code' => $item->code,
                'unit_price' => $item->unit_price,
                'tax_rate' => (string) (float) $item->tax_rate,
            ])
            ->values()
            ->all();
    }

    /** Seçicide görünen ad: "Ad · kod · 750,00 ₺". */
    public static function label(PriceItem $item): string
    {
        return implode(' · ', array_filter([$item->name, $item->code, Money::format($item->unit_price)]));
    }

    /**
     * @return array<string, mixed>
     */
    public static function toArray(PriceItem $item): array
    {
        return [
            'id' => $item->id,
            'type' => $item->type->value,
            'type_label' => $item->type->label(),
            'name' => $item->name,
            'code' => $item->code,
            'unit_price' => $item->unit_price,
            'tax_rate' => (string) (float) $item->tax_rate,
            'status' => $item->status->value,
            'sort_order' => $item->sort_order,
        ];
    }
}
