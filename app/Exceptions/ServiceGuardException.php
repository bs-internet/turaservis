<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Exceptions\Concerns\RendersAsWarning;
use RuntimeException;

/**
 * Servis iş kuralı ihlali (kapanmış kayda kalem eklemek, servisi olan müşteriyi
 * silmek, geçiş engeli vb.). `abort()` yerine kullanılır; genel 4xx sayfası
 * yerine kullanıcıya uyarı bildirimi olarak döner.
 */
class ServiceGuardException extends RuntimeException
{
    use RendersAsWarning;
}
