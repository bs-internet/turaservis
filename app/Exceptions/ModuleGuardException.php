<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Exceptions\Concerns\RendersAsWarning;
use RuntimeException;

/**
 * Modül açma / kapatma kuralı ihlali (ör. başka bir modülün ihtiyaç duyduğu
 * modülü kapatmak). Genel 422 yerine uyarı bildirimi olarak döner.
 */
class ModuleGuardException extends RuntimeException
{
    use RendersAsWarning;
}
