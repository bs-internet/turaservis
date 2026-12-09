<?php

declare(strict_types=1);

namespace App\Support\Service;

use App\Models\Setting;
use Illuminate\Support\Facades\DB;

/**
 * Servis numarası: `{önek}-{yıl}-{sıra}` (ör. TS-2026-000001) ya da yılsız
 * `{önek}-{sıra}`. Biçim Kurumsal Bilgiler › Servis numarası'ndan gelir (önek,
 * yıl yazılsın mı, sıranın hane sayısı); değişiklik yeni kayıtlardan geçerlidir.
 * Yıllı biçimde sıra her yıl baştan başlar, yılsızda kesintisiz sürer (sayaç
 * `year = 0` satırı). Sayaç `document_sequences` satırında kilitle artırılır,
 * iki eşzamanlı kabul aynı numarayı alamaz. Çağıran işlem bir transaction içinde
 * olmalıdır (kabul servisi öyle).
 */
final class ServiceNumberGenerator
{
    public const SEQUENCE_KEY = 'service_record';

    public const DEFAULT_PREFIX = 'TS';

    public const DEFAULT_DIGITS = 6;

    public const MIN_DIGITS = 4;

    public const MAX_DIGITS = 8;

    public function next(?int $year = null): string
    {
        $calendarYear = $year ?? (int) now()->format('Y');
        // Yılsız biçimde tek, kesintisiz sayaç.
        $year = self::yearly() ? $calendarYear : 0;

        $number = DB::transaction(function () use ($year): int {
            $row = DB::table('document_sequences')
                ->where('key', self::SEQUENCE_KEY)
                ->where('year', $year)
                ->lockForUpdate()
                ->first();

            if ($row === null) {
                DB::table('document_sequences')->insert([
                    'key' => self::SEQUENCE_KEY,
                    'year' => $year,
                    'last_number' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                return 1;
            }

            $next = (int) $row->last_number + 1;

            DB::table('document_sequences')
                ->where('id', $row->id)
                ->update(['last_number' => $next, 'updated_at' => now()]);

            return $next;
        });

        return self::format(self::prefix(), self::yearly() ? $calendarYear : null, $number, self::digits());
    }

    /** Biçimi uygular (ayar ekranındaki örnek de bununla yazılır). */
    public static function format(string $prefix, ?int $year, int $number, int $digits): string
    {
        $sequence = str_pad((string) $number, $digits, '0', STR_PAD_LEFT);

        return $year === null ? "{$prefix}-{$sequence}" : "{$prefix}-{$year}-{$sequence}";
    }

    /** Yıl numarada yazılsın mı (varsayılan evet; '0' = hayır). */
    public static function yearly(): bool
    {
        return (string) Setting::get('service_number_year') !== '0';
    }

    public static function digits(): int
    {
        $digits = (int) Setting::get('service_number_digits');

        return $digits === 0 ? self::DEFAULT_DIGITS : max(self::MIN_DIGITS, min(self::MAX_DIGITS, $digits));
    }

    public static function prefix(): string
    {
        $prefix = strtoupper(trim((string) Setting::get('service_number_prefix')));

        return $prefix !== '' ? $prefix : self::DEFAULT_PREFIX;
    }
}
