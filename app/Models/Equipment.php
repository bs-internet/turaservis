<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\EquipmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Müşterinin cihazı / ekipmanı. Ekranda varsayılan adı "Cihaz".
 *
 * @property string $id
 * @property string $account_id
 * @property string|null $equipment_category_id
 * @property string|null $equipment_brand_id
 * @property string|null $model
 * @property string|null $serial_no
 * @property string|null $notes
 * @property CarbonImmutable $created_at
 */
#[Fillable([
    'account_id',
    'equipment_category_id',
    'equipment_brand_id',
    'model',
    'serial_no',
    'notes',
])]
class Equipment extends Model
{
    /** @use HasFactory<EquipmentFactory> */
    use HasFactory, HasUuids, SoftDeletes;

    protected $table = 'equipment';

    /**
     * Seri no: kırpılır, büyük harfe çevrilir, boşsa null. Aksi hâlde "ab-123"
     * ile "AB-123" iki ayrı cihaz olurdu.
     */
    public static function normalizeSerial(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : mb_strtoupper($value, 'UTF-8');
    }

    public function setSerialNoAttribute(?string $value): void
    {
        $this->attributes['serial_no'] = self::normalizeSerial($value);
    }

    /** Müşteri (hesap). */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(EquipmentCategory::class, 'equipment_category_id');
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(EquipmentBrand::class, 'equipment_brand_id');
    }

    /** @return HasMany<ServiceRecord, $this> */
    public function serviceRecords(): HasMany
    {
        return $this->hasMany(ServiceRecord::class);
    }

    /** Ekranda okunan ad: "Arçelik 9 kg — Çamaşır makinesi". */
    public function label(): string
    {
        $name = trim(($this->brand?->name ?? '').' '.($this->model ?? ''));
        $category = $this->category?->name;

        return match (true) {
            $name !== '' && $category !== null => "{$name} — {$category}",
            $name !== '' => $name,
            $category !== null => $category,
            default => 'Cihaz',
        };
    }

    #[Scope]
    protected function search(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);

        if ($term === '') {
            return;
        }

        $query->where(function (Builder $q) use ($term): void {
            $q->where('serial_no', 'like', '%'.mb_strtoupper($term, 'UTF-8').'%')
                ->orWhere('model', 'like', "%{$term}%")
                ->orWhereHas('brand', fn (Builder $b) => $b->where('name', 'like', "%{$term}%"))
                ->orWhereHas('customer', fn (Builder $c) => $c->search($term));
        });
    }
}
