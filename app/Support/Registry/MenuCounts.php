<?php

declare(strict_types=1);

namespace App\Support\Registry;

use App\Models\ServiceRecord;
use App\Models\User;

/**
 * Kenar çubuğu rozetlerinin sayaçları.
 *
 * {@see MenuRegistry} bunları istek anında ve **yalnız görünen öğe için**
 * çağırır; yetkisi olmayanın öğesi için sorgu çalışmaz. İki kural:
 *
 *  - **Sayı, kullanıcının görebildiği kadarıdır.** Servis sayacı modüllerin
 *    kayıt kapsamından geçer ({@see ExtensionRegistry::applyScope()}); ör.
 *    Ekip'te teknisyenin rozetinde bütün atölyenin işi değil kendi işi yazar.
 *  - **Sıfır rozet çizilmez** (`null`): "0" bir uyarı değil, her ekranda duran
 *    bir gürültüdür.
 *
 * Rozet her öğeye değil, bekleyen işi olan öğeye konur; sayaç "buraya bakmam
 * gerekiyor mu" sorusunun cevabıdır. Modüller kendi öğelerine `count` verir.
 */
final class MenuCounts
{
    /** Kapanmamış (teslim edilmemiş, iptal edilmemiş) servisler. */
    public static function openServices(?User $user): ?int
    {
        if ($user === null) {
            return null;
        }

        $query = app(ExtensionRegistry::class)->applyScope('service', ServiceRecord::query()->open(), request());

        return self::nonZero($query->count());
    }

    private static function nonZero(int $count): ?int
    {
        return $count > 0 ? $count : null;
    }
}
