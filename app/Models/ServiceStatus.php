<?php

declare(strict_types=1);

namespace App\Models;

use App\Concerns\HasSortOrder;
use App\Enums\ServiceStatusCode;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Servis durumu. Kodu değişmez (akış kuralları koda bakar); adı ve rengi
 * Tanımlar'dan düzenlenir. Satırlar `ServiceStatusRegistry::sync()` ile
 * çekirdeğin ve açık modüllerin bildirdiği durumlardan oluşturulur.
 *
 * @property string $id
 * @property string $code
 * @property string $name
 * @property string $color
 * @property string|null $source
 * @property int $sort_order
 */
#[Fillable([
    'code',
    'name',
    'color',
    'source',
    'sort_order',
])]
class ServiceStatus extends Model
{
    use HasSortOrder, HasUuids;

    /** @return HasMany<ServiceRecord, $this> */
    public function serviceRecords(): HasMany
    {
        return $this->hasMany(ServiceRecord::class);
    }

    public static function idFor(string|ServiceStatusCode $code): string
    {
        $code = $code instanceof ServiceStatusCode ? $code->value : $code;

        return (string) self::query()->where('code', $code)->value('id');
    }

    public function isClosed(): bool
    {
        return ServiceStatusCode::isClosed($this->code);
    }
}
