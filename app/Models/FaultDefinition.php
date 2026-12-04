<?php

declare(strict_types=1);

namespace App\Models;

use App\Concerns\HasSortOrder;
use App\Concerns\HasStatus;
use App\Enums\Status;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Tanımlı arıza ya da hasar (Servis Tanımları → Tanımlı Arızalar / Tanımlı
 * Hasarlar; `kind`). Kayıt açılırken seçilir; kayıtta ad olarak saklanır
 * (`service_records.faults` / `damages`), ad sonradan değişse de geçmiş
 * kayıt değişmez.
 *
 * @property string $kind
 * @property string $id
 * @property string $name
 * @property string|null $equipment_category_id
 * @property Status $status
 * @property int $sort_order
 */
#[Fillable([
    'kind',
    'name',
    'equipment_category_id',
    'status',
    'sort_order',
])]
class FaultDefinition extends Model
{
    use HasSortOrder, HasStatus, HasUuids, SoftDeletes;

    public const FAULT = 'fault';

    public const DAMAGE = 'damage';

    protected function casts(): array
    {
        return [
            'status' => Status::class,
            'sort_order' => 'integer',
        ];
    }

    /** @return BelongsTo<EquipmentCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(EquipmentCategory::class, 'equipment_category_id');
    }
}
