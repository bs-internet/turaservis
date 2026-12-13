<?php

declare(strict_types=1);

namespace App\Support\Activity;

use App\Support\ActivitySubjectLabels;
use Illuminate\Support\Str;

/**
 * Etkinlik satırındaki alan adlarının Türkçe karşılığı.
 *
 * Etiket log'a yazılmaz, görüntülemede çözülür ({@see ActivitySubjectLabels}
 * ile aynı gerekçe): etiketi düzeltmek geçmişin tamamını düzeltir.
 */
final class ActivityFieldLabels
{
    private const array LABELS = [
        'name' => 'Ad',
        'title' => 'Ad',
        'legal_name' => 'Ticari unvan',
        'code' => 'Kod',
        'status' => 'Durum',
        'sort_order' => 'Sıra',
        'description' => 'Açıklama',
        'notes' => 'Not',
        'note' => 'Not',
        'type' => 'Tür',
        'color' => 'Renk',
        'parent_id' => 'Üst kategori',
        'country_id' => 'Ülke',
        'city_id' => 'İl',
        'district_id' => 'İlçe',
        'address' => 'Adres',
        'postal_code' => 'Posta kodu',
        'phone' => 'Telefon',
        'email' => 'E-posta',
        'tax_number' => 'Vergi / TC kimlik no',
        'tax_office' => 'Vergi dairesi',
        'contacts' => 'Yetkili kişiler',
        'locale' => 'Dil',
        'timezone' => 'Saat dilimi',
        'equipment_category_id' => 'Kategori',
        'equipment_brand_id' => 'Marka',
        'model' => 'Model',
        'serial_no' => 'Seri numarası',
        'quantity' => 'Adet',
        'unit_price' => 'Birim fiyat',
        'tax_rate' => 'KDV oranı',
        'complaint' => 'Arıza / şikâyet',
        'accessories' => 'Aksesuarlar',
        'intake_note' => 'Kayıt notu',
        'tracking_url' => 'Takip bağlantısı',
        'arrived_by_cargo' => 'Kargoyla geldi',
        'arrival_carrier_name' => 'Geliş kargo firması',
        'arrival_tracking_number' => 'Geliş takip no',
    ];

    public static function for(string $field): string
    {
        // Özel alan: anahtar etiketin kendisidir ("custom:BTU").
        if (str_starts_with($field, 'custom:')) {
            return substr($field, 7);
        }

        return self::LABELS[$field] ?? Str::of($field)->replace('_', ' ')->ucfirst()->toString();
    }
}
