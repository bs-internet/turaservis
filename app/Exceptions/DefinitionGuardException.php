<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Exceptions\Concerns\RendersAsWarning;
use RuntimeException;

class DefinitionGuardException extends RuntimeException
{
    use RendersAsWarning;
}
