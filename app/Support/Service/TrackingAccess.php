<?php

declare(strict_types=1);

namespace App\Support\Service;

use App\Models\ServiceRecord;
use Illuminate\Http\Request;

/**
 * Takip sayfasının şifresi: kabulde üretilen 6 haneli kod, kayıt fişine
 * basılır. İmzalı bağlantı tek başına kaydı açmaz; şifre girilince kayıt bu
 * oturumda açık kalır. (Üyeliği olan müşteri kaydı üye alanında görür.)
 *
 * Modüllerin takip sayfasından yazma uçları (ör. teklif onayı) da
 * {@see self::unlocked()} ile kontrol eder.
 */
final class TrackingAccess
{
    public const LENGTH = 6;

    private const SESSION_KEY = 'tracking.unlocked';

    public static function generate(): string
    {
        return str_pad((string) random_int(0, 10 ** self::LENGTH - 1), self::LENGTH, '0', STR_PAD_LEFT);
    }

    public static function matches(ServiceRecord $record, string $code): bool
    {
        $expected = (string) $record->tracking_code;
        $given = preg_replace('/\D/', '', $code) ?? '';

        return $expected !== '' && hash_equals($expected, $given);
    }

    public static function unlocked(Request $request, ServiceRecord $record): bool
    {
        return in_array($record->getKey(), (array) $request->session()->get(self::SESSION_KEY, []), true);
    }

    public static function unlock(Request $request, ServiceRecord $record): void
    {
        $ids = (array) $request->session()->get(self::SESSION_KEY, []);
        $ids[] = $record->getKey();

        // Oturumda yalnız son birkaç kayıt tutulur.
        $request->session()->put(self::SESSION_KEY, array_slice(array_values(array_unique($ids)), -10));
    }
}
