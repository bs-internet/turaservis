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
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Cihaz kategorisi (iç içe olabilir: Klima → Split klima).
 *
 * @property string $id
 * @property string|null $parent_id
 * @property string $name
 * @property Status $status
 * @property int $sort_order
 */
#[Fillable([
    'parent_id',
    'name',
    'status',
    'sort_order',
])]
class EquipmentCategory extends Model
{
    use HasSortOrder, HasStatus, HasUuids, SoftDeletes;

    protected function casts(): array
    {
        return [
            'status' => Status::class,
            'sort_order' => 'integer',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /** @return HasMany<EquipmentCategory, $this> */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /** @return HasMany<Equipment, $this> */
    public function equipment(): HasMany
    {
        return $this->hasMany(Equipment::class);
    }

    /** Ekranda okunan ad: "Klima › Split klima". */
    public function fullName(): string
    {
        return $this->parent !== null ? $this->parent->name.' › '.$this->name : $this->name;
    }
}
