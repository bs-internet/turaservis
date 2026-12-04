<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Arıza tespiti. Her girişte yeni sürüm açılır; geçerli tespit en yüksek
 * `revision`dır, öncekiler geçmiş olarak kalır. `finding` ve `work`
 * müşteriye gösterilir, `internal_note` gösterilmez.
 *
 * @property string $id
 * @property string $service_record_id
 * @property int $revision
 * @property string|null $user_id
 * @property string $finding
 * @property string|null $work
 * @property string|null $internal_note
 * @property CarbonImmutable $created_at
 */
#[Fillable([
    'revision',
    'user_id',
    'finding',
    'work',
    'internal_note',
])]
class ServiceDiagnosis extends Model
{
    use HasUuids;

    protected $table = 'service_diagnoses';

    protected function casts(): array
    {
        return [
            'revision' => 'integer',
        ];
    }

    /** @return BelongsTo<ServiceRecord, $this> */
    public function serviceRecord(): BelongsTo
    {
        return $this->belongsTo(ServiceRecord::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
