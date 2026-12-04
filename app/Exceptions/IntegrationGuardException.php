<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Exceptions\Concerns\RendersAsWarning;
use RuntimeException;

/**
 * Entegrasyon kuralları (eksik ayarla açma, kurulu olmayan entegrasyon)
 * ihlal edildiğinde uyarı bildirimiyle geri döner.
 */
class IntegrationGuardException extends RuntimeException
{
    use RendersAsWarning;
}
