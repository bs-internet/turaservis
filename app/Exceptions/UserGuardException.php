<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Exceptions\Concerns\RendersAsWarning;
use RuntimeException;

/**
 * Kullanıcı / görev yönetimindeki koruma kuralları (hiyerarşi, kendini
 * değiştirme, sistemin yönettiği görev) ihlal edildiğinde uyarı bildirimiyle
 * geri döner.
 */
class UserGuardException extends RuntimeException
{
    use RendersAsWarning;
}
