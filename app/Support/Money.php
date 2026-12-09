<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Para tutarları veritabanında **kuruş** (tam sayı) olarak tutulur; kayan
 * nokta hatası toplamlara sızmasın. Formdan gelen "1.234,50" / "1234.5" gibi
 * değerler burada kuruşa, kuruş da ekranda gösterilecek ondalığa çevrilir.
 */
final class Money
{
    /**
     * Kullanıcı girdisini kuruşa çevirir. Hem "1.234,50" (Türkçe) hem "1234.50"
     * kabul edilir: son ayraç ondalık ayracı sayılır.
     */
    public static function toMinor(string|int|float|null $value): int
    {
        if ($value === null || $value === '') {
            return 0;
        }

        if (is_int($value)) {
            return $value * 100;
        }

        if (is_float($value)) {
            return (int) round($value * 100);
        }

        $value = self::normalize($value);
        $negative = str_starts_with($value, '-');
        [$whole, $fraction] = array_pad(explode('.', ltrim($value, '-+'), 2), 2, '');

        $minor = ((int) ($whole === '' ? '0' : $whole)) * 100
            + (int) substr(str_pad($fraction, 2, '0'), 0, 2)
            // Üçüncü ondalık hane yarım yukarı yuvarlanır.
            + ((int) substr($fraction, 2, 1) >= 5 ? 1 : 0);

        return $negative ? -$minor : $minor;
    }

    /** Girilen değer tutar olarak okunabiliyor mu (doğrulama). */
    public static function isValid(mixed $value): bool
    {
        return is_int($value) || is_float($value)
            || (is_string($value) && preg_match('/^-?\d+(\.\d+)?$/', self::normalize($value)) === 1);
    }

    /**
     * "1.234,50" → "1234.50", "1234,5" → "1234.5", "1234.50" olduğu gibi.
     * Hem nokta hem virgül varsa virgül ondalık, nokta binlik ayracıdır.
     */
    private static function normalize(string $value): string
    {
        $value = str_replace([' ', "\u{00A0}", '₺', 'TL'], '', trim($value));

        if (str_contains($value, ',')) {
            $value = str_replace(['.', ','], ['', '.'], $value);
        }

        return $value;
    }

    /** Kuruşu ondalık metne çevirir ("1234.50"); formlar bu değeri gösterir. */
    public static function toDecimal(int $minor): string
    {
        $sign = $minor < 0 ? '-' : '';
        $minor = abs($minor);

        return $sign.intdiv($minor, 100).'.'.str_pad((string) ($minor % 100), 2, '0', STR_PAD_LEFT);
    }

    /** Fiş ve e-postada okunan biçim: "1.234,50 ₺". */
    public static function format(int $minor): string
    {
        return number_format($minor / 100, 2, ',', '.').' ₺';
    }

    /**
     * Bir tutarın KDV'si (kuruş, yarım yukarı yuvarlanır).
     */
    public static function tax(int $minor, string|float $rate): int
    {
        return (int) round($minor * ((float) $rate) / 100);
    }
}
