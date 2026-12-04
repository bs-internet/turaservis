<?php

declare(strict_types=1);

namespace App\Enums;

enum ServiceItemType: string
{
    case Labor = 'labor';
    case Part = 'part';

    public function label(): string
    {
        return match ($this) {
            self::Labor => 'İşçilik',
            self::Part => 'Parça',
        };
    }
}
