<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Bir entegrasyonun kaydedilmiş ayarları ve açık olup olmadığı. `config`
 * şifreli saklanır ve serileştirmede gizlidir.
 *
 * @property string $id
 * @property string $key
 * @property string $name
 * @property array<string, mixed>|null $config
 * @property bool $is_active
 * @property CarbonImmutable|null $activated_at
 * @property string|null $updated_by
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['key', 'name', 'config', 'is_active', 'activated_at', 'updated_by'])]
#[Hidden(['config'])]
class Integration extends Model
{
    use HasUuids;

    protected function casts(): array
    {
        return [
            'config' => 'encrypted:array',
            'is_active' => 'boolean',
            'activated_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
