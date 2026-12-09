<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Bir kaydın özel alan değeri (metin; evet/hayır '1'/'0', tarih Y-m-d).
 *
 * @property string $id
 * @property string $custom_field_id
 * @property string $entity
 * @property string $subject_id
 * @property string|null $value
 */
#[Fillable([
    'custom_field_id',
    'entity',
    'subject_id',
    'value',
])]
class CustomFieldValue extends Model
{
    use HasUuids;

    /** @return BelongsTo<CustomField, $this> */
    public function field(): BelongsTo
    {
        return $this->belongsTo(CustomField::class, 'custom_field_id');
    }
}
