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
 * Tanımlı arıza, hasar ya da teslim öncesi kontrol maddesi (Servis Tanımları
 * → Tanımlı Arızalar / Tanımlı Hasarlar / Teslim Öncesi Kontrol; `kind`).
 * Arıza ve hasar kayıt açılırken, kontrol maddesi "Hazır"a geçerken seçilir;
 * ad olarak saklanır (`service_records.faults` / `damages`, `service_checks`),
 * ad sonradan değişse de geçmiş kayıt değişmez.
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

    /** Teslim öncesi kontrol maddesi: kayıt "Hazır"a geçerken sorulur (service_checks). */
    public const CHECK = 'check';

    /** Route `kind` varsayılanı → tür; bilinmeyen değer arıza sayılır. */
    public static function kindFrom(mixed $kind): string
    {
        return in_array($kind, [self::DAMAGE, self::CHECK], true) ? $kind : self::FAULT;
    }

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
