<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Teslim öncesi kontrol: kayıt "Hazır"a geçerken işaretlenen maddeler (ad
 * olarak; tanım sonradan değişse de geçmiş değişmez) ve not.
 *
 * @property string $id
 * @property string $service_record_id
 * @property string|null $user_id
 * @property list<string> $items
 * @property string|null $note
 * @property-read User|null $user
 */
#[Fillable([
    'user_id',
    'items',
    'note',
])]
class ServiceCheck extends Model
{
    use HasUuids;

    protected function casts(): array
    {
        return [
            'items' => 'array',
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
