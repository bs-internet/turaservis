<?php

declare(strict_types=1);

namespace App\Rules;

use App\Support\Phone\PhoneNumber;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Telefon alanı: saklanabilecek bir numara mı ({@see PhoneNumber::normalize()}).
 *
 * Biçim serbesttir ("0532 123 45 67", "+90 532 …"); numara olmayan değer
 * reddedilir. Kaydeden model numarayı E.164'e çevirir.
 */
final class PhoneNumberRule implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }

        if (! is_string($value) || ! PhoneNumber::isValid($value)) {
            $fail(':attribute geçerli bir telefon numarası değil.');
        }
    }
}
