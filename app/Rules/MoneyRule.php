<?php

declare(strict_types=1);

namespace App\Rules;

use App\Support\Money;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Tutar alanı: "1234,50" / "1.234,50" / "1234.50" biçimleri kabul edilir
 * (bkz. Money::toMinor). Negatif tutar ve üst sınırı aşan değer reddedilir.
 */
final class MoneyRule implements ValidationRule
{
    public function __construct(
        private readonly bool $allowZero = true,
        private readonly int $maxMinor = 99_999_999_999,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }

        if (! Money::isValid($value)) {
            $fail(':attribute geçerli bir tutar değil.');

            return;
        }

        $minor = Money::toMinor($value);

        if ($minor < 0 || (! $this->allowZero && $minor === 0)) {
            $fail($this->allowZero ? ':attribute sıfırdan küçük olamaz.' : ':attribute sıfırdan büyük olmalı.');

            return;
        }

        if ($minor > $this->maxMinor) {
            $fail(':attribute çok büyük.');
        }
    }
}
