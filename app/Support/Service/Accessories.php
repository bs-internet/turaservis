<?php

declare(strict_types=1);

namespace App\Support\Service;

use App\Enums\Status;
use App\Models\Accessory;

/**
 * Servis kaydında cihazla birlikte bırakılan aksesuarlar: kayıtta ad listesi
 * (`service_records.accessories`, JSON). Öneriler Cihazlar → Aksesuarlar
 * listesinden (`accessories` tablosu) gelir; kayıtta yeni bir ad yazılınca
 * listeye eklenir (EquipmentCatalogService::rememberAccessories).
 */
final class Accessories
{
    /**
     * Kurulumda listeye eklenen sık kullanılanlar.
     *
     * @var list<string>
     */
    public const DEFAULTS = [
        'Şarj aleti',
        'Adaptör',
        'Kablo',
        'Çanta',
        'Kutu',
        'Kılıf',
        'Pil',
        'Batarya',
        'Hafıza kartı',
        'SIM kart',
        'Kumanda',
        'Kulaklık',
        'Kalem',
        'Klavye',
        'Fare',
    ];

    /**
     * Girilen listeyi temizler: boşlar atılır, aynı ad (büyük/küçük harf
     * farkı gözetmeden) bir kez kalır. Boş liste null döner.
     *
     * @return list<string>|null
     */
    public static function normalize(mixed $value): ?array
    {
        if (! is_array($value)) {
            return null;
        }

        $seen = [];
        $list = [];

        foreach ($value as $item) {
            $name = is_string($item) ? trim(preg_replace('/\s+/u', ' ', $item) ?? '') : '';
            $key = self::fold($name);

            if ($name === '' || isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $list[] = $name;
        }

        return $list === [] ? null : $list;
    }

    /**
     * Öneri listesi: Aksesuarlar ekranındaki kullanımdaki kayıtlar, Türkçe
     * alfabe sırasıyla.
     *
     * @return list<string>
     */
    public static function suggestions(): array
    {
        $names = Accessory::query()
            ->where('status', Status::Active->value)
            ->pluck('name')
            ->all();

        $list = self::normalize($names) ?? [];
        $collator = class_exists(\Collator::class) ? new \Collator('tr_TR') : null;
        usort($list, fn (string $a, string $b): int => $collator?->compare($a, $b) ?: strcmp(self::fold($a), self::fold($b)));

        return $list;
    }

    /** Türkçe büyük/küçük harf eşlemesi (I → ı, İ → i); arayüzdeki tr-TR ile aynı. */
    public static function fold(string $name): string
    {
        return mb_strtolower(strtr($name, ['I' => 'ı', 'İ' => 'i']), 'UTF-8');
    }

    /** Fiş / belge için tek satır. */
    public static function line(?array $accessories): ?string
    {
        return $accessories === null || $accessories === [] ? null : implode(', ', $accessories);
    }
}
