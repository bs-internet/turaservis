<?php

declare(strict_types=1);

namespace App\Models;

use App\Concerns\HasSortOrder;
use App\Concerns\HasStatus;
use App\Enums\Status;
use App\Support\CustomFields\CustomFields;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Özel alan tanımı (Servis Tanımları → Özel Alanlar). Değerleri
 * `custom_field_values`'ta; okuma / yazma {@see CustomFields}.
 *
 * @property string $id
 * @property string $entity
 * @property string $label
 * @property string $type
 * @property list<string>|null $options
 * @property bool $required
 * @property string|null $equipment_category_id
 * @property bool $show_to_customer
 * @property Status $status
 * @property int $sort_order
 */
#[Fillable([
    'entity',
    'label',
    'type',
    'options',
    'required',
    'equipment_category_id',
    'show_to_customer',
    'status',
    'sort_order',
])]
class CustomField extends Model
{
    use HasSortOrder, HasStatus, HasUuids, SoftDeletes;

    public const TYPES = [
        'text' => 'Kısa metin',
        'textarea' => 'Uzun metin',
        'number' => 'Sayı',
        'date' => 'Tarih',
        'select' => 'Seçim listesi',
        'boolean' => 'Evet / hayır',
    ];

    protected function casts(): array
    {
        return [
            'options' => 'array',
            'required' => 'boolean',
            'show_to_customer' => 'boolean',
            'status' => Status::class,
            'sort_order' => 'integer',
        ];
    }

    /** @return BelongsTo<EquipmentCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(EquipmentCategory::class, 'equipment_category_id');
    }

    /** @return HasMany<CustomFieldValue, $this> */
    public function values(): HasMany
    {
        return $this->hasMany(CustomFieldValue::class);
    }
}
