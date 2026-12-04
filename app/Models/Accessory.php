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
 * Cihazla birlikte bırakılan aksesuar tanımı (Cihazlar → Aksesuarlar).
 * Servis kaydında aksesuarlar ad olarak saklanır; bu liste kayıt formunda
 * öneri olur. Kayıtta yeni bir ad yazılınca buraya eklenir.
 *
 * @property string $id
 * @property string $name
 * @property Status $status
 * @property int $sort_order
 */
#[Fillable([
    'name',
    'status',
    'sort_order',
])]
class Accessory extends Model
{
    use HasSortOrder, HasStatus, HasUuids, SoftDeletes;

    protected function casts(): array
    {
        return [
            'status' => Status::class,
            'sort_order' => 'integer',
        ];
    }
}
