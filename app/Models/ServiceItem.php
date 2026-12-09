<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ServiceItemType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Servis kalemi (işçilik ya da parça). Birim fiyat KDV hariç, kuruş; satır
 * KDV oranını dondurur. Satır tutarlarını yalnız `ServiceItemService` yazar.
 *
 * @property string $id
 * @property string $service_record_id
 * @property string|null $price_item_id
 * @property ServiceItemType $type
 * @property string $description
 * @property string $quantity
 * @property int $unit_price
 * @property string $tax_rate
 * @property int $line_subtotal
 * @property int $line_tax
 * @property int $line_total
 * @property int $sort_order
 */
#[Fillable([
    'price_item_id',
    'type',
    'description',
    'quantity',
    'unit_price',
    'tax_rate',
    'line_subtotal',
    'line_tax',
    'line_total',
    'sort_order',
])]
class ServiceItem extends Model
{
    use HasUuids;

    protected function casts(): array
    {
        return [
            'type' => ServiceItemType::class,
            'quantity' => 'decimal:2',
            'unit_price' => 'integer',
            'tax_rate' => 'decimal:2',
            'line_subtotal' => 'integer',
            'line_tax' => 'integer',
            'line_total' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function serviceRecord(): BelongsTo
    {
        return $this->belongsTo(ServiceRecord::class);
    }

    /** Kalemin seçildiği fiyat listesi kalemi (silinmiş olabilir). @return BelongsTo<PriceItem, $this> */
    public function priceItem(): BelongsTo
    {
        return $this->belongsTo(PriceItem::class)->withTrashed();
    }
}
