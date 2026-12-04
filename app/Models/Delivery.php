<?php

declare(strict_types=1);

namespace App\Models;

use App\Concerns\NormalizesPhoneNumbers;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Teslim tutanağı; teslim alanın künyesi dondurulur.
 *
 * @property string $id
 * @property string $service_record_id
 * @property string $recipient_name
 * @property string|null $recipient_phone
 * @property string|null $recipient_relation
 * @property string|null $delivered_by
 * @property CarbonImmutable $delivered_at
 * @property string|null $note
 */
#[Fillable([
    'recipient_name',
    'recipient_phone',
    'recipient_relation',
    'delivered_by',
    'delivered_at',
    'note',
])]
class Delivery extends Model
{
    use HasUuids, NormalizesPhoneNumbers;

    protected function casts(): array
    {
        return [
            'delivered_at' => 'immutable_datetime',
        ];
    }

    protected function phoneAttributes(): array
    {
        return ['recipient_phone'];
    }

    public function serviceRecord(): BelongsTo
    {
        return $this->belongsTo(ServiceRecord::class);
    }

    public function deliverer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delivered_by');
    }
}
