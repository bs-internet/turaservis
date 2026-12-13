<?php

declare(strict_types=1);

namespace App\Models;

use App\Concerns\HasSortOrder;
use App\Concerns\HasStatus;
use App\Enums\Status;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Kargo firması (Tanımlamalar → Kargo Firmaları). Ücretle ilgilenilmez:
 * kargoyla gelen / gönderilen cihazda seçilir, takip bağlantısını verir.
 *
 * @property string $id
 * @property string $name
 * @property string|null $tracking_url
 */
#[Fillable([
    'name',
    'tracking_url',
    'status',
    'sort_order',
])]
class Carrier extends Model
{
    use HasSortOrder, HasStatus, HasUuids, SoftDeletes;

    /** Takip bağlantısı şablonunda takip numarasının yeri. */
    public const CODE = '{code}';

    protected function casts(): array
    {
        return [
            'status' => Status::class,
        ];
    }

    /**
     * Takip bağlantısı: şablondaki {code} takip numarasıyla değişir. Şablonda
     * {code} yoksa bağlantı olduğu gibi verilir (firmanın sorgu sayfası).
     */
    public function trackingLink(?string $number): ?string
    {
        return self::link($this->tracking_url, $number);
    }

    public static function link(?string $template, ?string $number): ?string
    {
        if (blank($template) || blank($number)) {
            return null;
        }

        return str_replace(self::CODE, rawurlencode(trim((string) $number)), (string) $template);
    }
}
