<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Durum geçişi: kim, ne zaman, hangi durumdan hangisine. Kod ve ad dondurulur.
 *
 * @property string $id
 * @property string $service_record_id
 * @property string|null $from_code
 * @property string $to_code
 * @property string|null $from_name
 * @property string $to_name
 * @property string|null $note
 * @property string|null $changed_by
 * @property CarbonImmutable $changed_at
 */
#[Fillable([
    'from_code',
    'to_code',
    'from_name',
    'to_name',
    'note',
    'changed_by',
    'changed_at',
])]
class ServiceStatusChange extends Model
{
    use HasUuids;

    protected function casts(): array
    {
        return [
            'changed_at' => 'immutable_datetime',
        ];
    }

    public function serviceRecord(): BelongsTo
    {
        return $this->belongsTo(ServiceRecord::class);
    }

    public function changer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
