<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Servise düşülen iç not; müşteriye gösterilmez.
 *
 * @property string $id
 * @property string $service_record_id
 * @property string|null $user_id
 * @property string $note
 * @property CarbonImmutable $created_at
 */
#[Fillable([
    'user_id',
    'note',
])]
class ServiceNote extends Model
{
    use HasUuids;

    public function serviceRecord(): BelongsTo
    {
        return $this->belongsTo(ServiceRecord::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
