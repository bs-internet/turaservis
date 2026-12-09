<?php

declare(strict_types=1);

namespace App\Models;

use App\Concerns\HasSortOrder;
use App\Concerns\HasStatus;
use App\Enums\ServiceItemType;
use App\Enums\Status;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Fiyat listesi kalemi (Servis Tanımları → Fiyat Listesi): parça ya da
 * işçilik, KDV hariç birim fiyat (kuruş) ve KDV oranı. Servis kalemine
 * kopyalanır; kalem `price_item_id` ile bağı izler.
 *
 * @property string $id
 * @property ServiceItemType $type
 * @property string $name
 * @property string|null $code
 * @property int $unit_price
 * @property string $tax_rate
 * @property Status $status
 * @property int $sort_order
 */
#[Fillable([
    'type',
    'name',
    'code',
    'unit_price',
    'tax_rate',
    'status',
    'sort_order',
])]
class PriceItem extends Model
{
    use HasSortOrder, HasStatus, HasUuids, SoftDeletes;

    protected function casts(): array
    {
        return [
            'type' => ServiceItemType::class,
            'unit_price' => 'integer',
            'tax_rate' => 'decimal:2',
            'status' => Status::class,
            'sort_order' => 'integer',
        ];
    }

    /** @return HasMany<ServiceItem, $this> */
    public function serviceItems(): HasMany
    {
        return $this->hasMany(ServiceItem::class);
    }
}
