<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Str;

class ActivitySubjectLabels
{
    public static function for(?string $subjectType): ?string
    {
        if ($subjectType === null || $subjectType === '') {
            return null;
        }

        // Modül modelleri kendi adını verir: `public const ACTIVITY_LABEL = 'Parça';`
        if (class_exists($subjectType) && defined("{$subjectType}::ACTIVITY_LABEL")) {
            return (string) constant("{$subjectType}::ACTIVITY_LABEL");
        }

        $className = class_basename($subjectType);

        return match ($className) {
            'Accessory' => 'Aksesuar',
            'FaultDefinition' => 'Tanımlı arıza',
            'PriceItem' => 'Fiyat listesi kalemi',
            'CustomField' => 'Özel alan',
            'Account' => 'Hesap',
            'Carrier' => 'Kargo Firması',
            'City' => 'İl',
            'Country' => 'Ülke',
            'Currency' => 'Para Birimi',
            'District' => 'İlçe',
            'Integration' => 'Entegrasyon',
            'Language' => 'Dil',
            'Media' => 'Medya',
            'Permission' => 'İzin',
            'Role' => 'Görev',
            'Setting' => 'Ayar',
            'Tax' => 'Vergi Oranı',
            'User' => 'Kullanıcı',
            default => Str::of($className)->headline()->toString(),
        };
    }

    /**
     * @return array{value: string, label: string}
     */
    public static function option(string $subjectType): array
    {
        $value = class_basename($subjectType);

        return [
            'value' => $value,
            'label' => self::for($subjectType) ?? $value,
        ];
    }
}
