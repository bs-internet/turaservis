<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Laravel\Sanctum\PersonalAccessToken as SanctumPersonalAccessToken;

/**
 * API anahtarı. Yetenekler: `read` (okuma) ve `write` (değiştirme). Anahtar
 * sahibinin görevindeki izinlerle sınırlıdır; izin dışı uç noktalar 403 döner.
 */
class PersonalAccessToken extends SanctumPersonalAccessToken
{
    use HasUuids;

    public const READ = 'read';

    public const WRITE = 'write';
}
