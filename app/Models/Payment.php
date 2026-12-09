<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PaymentMethod;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tahsilat (kuruş). Fatura değildir; sistem fatura kesmez.
 *
 * @property string $id
 * @property string $service_record_id
 * @property string|null $account_id
 * @property int $amount
 * @property PaymentMethod $method
 * @property CarbonImmutable $paid_at
 * @property string|null $received_by
 * @property string|null $note
 */
#[Fillable([
    'amount',
    'method',
    'paid_at',
    'received_by',
    'note',
])]
class Payment extends Model
{
    use HasUuids;

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'method' => PaymentMethod::class,
            'paid_at' => 'immutable_datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Payment $payment): void {
            $payment->account_id ??= $payment->serviceRecord?->account_id;
        });
    }

    public function serviceRecord(): BelongsTo
    {
        return $this->belongsTo(ServiceRecord::class);
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }
}
