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
 * Teslim tutanağı; teslim alanın künyesi dondurulur. Teslim elden ya da
 * kargoyla olur; kargoda firma adı dondurulur, takip bağlantısı firmanın
 * şablonundan üretilir.
 *
 * @property string $id
 * @property string $service_record_id
 * @property string $method
 * @property string|null $carrier_id
 * @property string|null $carrier_name
 * @property string|null $tracking_number
 * @property string $recipient_name
 * @property string|null $recipient_phone
 * @property string|null $recipient_relation
 * @property string|null $delivered_by
 * @property CarbonImmutable $delivered_at
 * @property string|null $note
 */
#[Fillable([
    'method',
    'carrier_id',
    'carrier_name',
    'tracking_number',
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

    /** Elden teslim. */
    public const HAND = 'hand';

    /** Kargoyla gönderim. */
    public const CARGO = 'cargo';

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

    public function carrier(): BelongsTo
    {
        return $this->belongsTo(Carrier::class)->withTrashed();
    }

    public function byCargo(): bool
    {
        return $this->method === self::CARGO;
    }

    /** Kargo takip bağlantısı (kargoyla gönderildiyse ve firmanın şablonu varsa). */
    public function trackingLink(): ?string
    {
        return $this->byCargo() ? $this->carrier?->trackingLink($this->tracking_number) : null;
    }
}
