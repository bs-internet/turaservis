<?php

declare(strict_types=1);

namespace App\Support\Phone;

use App\Rules\PhoneNumberRule;

/**
 * Telefon numarasının tek biçimi.
 *
 * Numara **E.164** olarak saklanır (`+905321234567`). Serbest metin olarak
 * tutulduğunda "0532 123 45 67", "532-123-4567" ve "+90 532 …" aynı kişinin üç
 * ayrı değeri olur: arama tutmaz ve biriken
 * kirli satırı sonradan temizlemek, bugün kuralı yazmaktan çok daha pahalıdır.
 *
 * Kurallar:
 *  - Başında `+` ya da `00` olan numara uluslararası kabul edilir.
 *  - Ön eksiz 10 hane (`5321234567`), `0` ile 11 hane (`05321234567`) ve `90`
 *    ile 12 hane Türkiye numarasıdır.
 *  - Harf içeren ya da bu kalıplara uymayan değer numara değildir; tahmin
 *    edilmez, `null` döner ve doğrulama reddeder ({@see PhoneNumberRule}).
 */
final class PhoneNumber
{
    private const string ALLOWED = '/^\+?[\d\s().\-\/]+$/';

    public static function normalize(?string $value): ?string
    {
        $value = trim((string) $value);

        if ($value === '' || preg_match(self::ALLOWED, $value) !== 1) {
            return null;
        }

        $digits = (string) preg_replace('/\D/', '', $value);

        $normalized = match (true) {
            str_starts_with($value, '+') => '+'.$digits,
            str_starts_with($digits, '00') => '+'.substr($digits, 2),
            strlen($digits) === 12 && str_starts_with($digits, '90') => '+'.$digits,
            strlen($digits) === 11 && str_starts_with($digits, '0') => '+90'.substr($digits, 1),
            strlen($digits) === 10 && ! str_starts_with($digits, '0') => '+90'.$digits,
            default => null,
        };

        if ($normalized === null) {
            return null;
        }

        $length = strlen($normalized) - 1;

        if ($length < 8 || $length > 15) {
            return null;
        }

        // Türkiye numarası ülke kodundan sonra tam 10 hanedir ve 0 ile başlamaz.
        if (str_starts_with($normalized, '+90') && preg_match('/^\+90[1-9]\d{9}$/', $normalized) !== 1) {
            return null;
        }

        return $normalized;
    }

    public static function isValid(?string $value): bool
    {
        return self::normalize($value) !== null;
    }

    /**
     * Türkiye cep telefonu mu.
     */
    public static function isMobile(?string $value): bool
    {
        return preg_match('/^\+905\d{9}$/', (string) self::normalize($value)) === 1;
    }

    /**
     * Ekranda ve fişte okunan hâli: "0532 123 45 67". Türkiye dışı numara
     * E.164 olarak kalır.
     */
    public static function format(?string $value): ?string
    {
        $normalized = self::normalize($value);

        if ($normalized === null) {
            return null;
        }

        if (! str_starts_with($normalized, '+90')) {
            return $normalized;
        }

        $national = '0'.substr($normalized, 3);

        return substr($national, 0, 4).' '.substr($national, 4, 3).' '.substr($national, 7, 2).' '.substr($national, 9, 2);
    }

    /**
     * Kodun hangi numaraya gittiğini söyler, numarayı vermez: "0532 *** ** 67".
     */
    public static function mask(?string $value): ?string
    {
        $normalized = self::normalize($value);

        if ($normalized === null) {
            return null;
        }

        if (str_starts_with($normalized, '+90')) {
            return '0'.substr($normalized, 3, 3).' *** ** '.substr($normalized, -2);
        }

        return substr($normalized, 0, 4).' *** '.substr($normalized, -2);
    }

    /**
     * Aramada kullanılacak rakam dizisi — terim telefon gibi görünüyorsa.
     *
     * Saklanan değer `+90…` ile başlar; kullanıcı ise "0555 999" yazar. Baştaki
     * `0`, `90` ya da `+90` atılır ki parça eşleşmesi tutsun.
     */
    public static function searchDigits(string $term): ?string
    {
        $term = trim($term);

        if (preg_match(self::ALLOWED, $term) !== 1) {
            return null;
        }

        $digits = (string) preg_replace('/\D/', '', $term);

        if (strlen($digits) < 4) {
            return null;
        }

        return (string) preg_replace('/^(?:0090|90(?=\d{10}$)|0)/', '', $digits);
    }
}
