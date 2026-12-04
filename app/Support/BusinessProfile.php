<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\City;
use App\Models\District;
use App\Models\Setting;

/**
 * Kurumsal bilgiler (Genel Ayarlar → Kurumsal Bilgiler): fişlerin, takip
 * sayfasının, müşteri e-postalarının ve eklentilerin belgelerinin (teklif,
 * fatura vb.) başında kullanılan tek kaynak. Firma adı girilmemişse panel adı.
 */
final class BusinessProfile
{
    /** Ayar anahtarı => belge alanı. */
    public const KEYS = [
        'business_name' => 'name',
        'business_title' => 'title',
        'business_phone' => 'phone',
        'business_email' => 'email',
        'business_website' => 'website',
        'business_address' => 'address',
        'business_tax_office' => 'tax_office',
        'business_tax_number' => 'tax_number',
    ];

    /** Adresin il / ilçe / posta kodu ayarları (il ve ilçe tanımlamalardaki kaydın id'si). */
    public const LOCATION_KEYS = [
        'business_city_id',
        'business_district_id',
        'business_postal_code',
    ];

    /**
     * `address` tam adrestir (açık adres + "posta kodu ilçe / il" satırı): belgeler
     * yalnız onu basar. Parçalar ayrıca `street`, `postal_code`, `district`, `city`.
     *
     * @return array{name: string, title: ?string, phone: ?string, email: ?string, website: ?string, address: ?string, street: ?string, postal_code: ?string, district: ?string, city: ?string, tax_office: ?string, tax_number: ?string, logo: string}
     */
    public static function toArray(): array
    {
        $settings = Setting::allCached();
        $profile = [];

        foreach (self::KEYS as $key => $field) {
            $value = trim((string) ($settings[$key] ?? ''));
            $profile[$field] = $value !== '' ? $value : null;
        }

        $profile['name'] ??= Branding::name();
        $profile['logo'] = Branding::logo();

        $profile['street'] = $profile['address'];
        $profile['postal_code'] = trim((string) ($settings['business_postal_code'] ?? '')) ?: null;
        $profile['city'] = self::name(City::class, $settings['business_city_id'] ?? null);
        $profile['district'] = self::name(District::class, $settings['business_district_id'] ?? null);
        $profile['address'] = self::fullAddress($profile['street'], $profile['postal_code'], $profile['district'], $profile['city']);

        /** @var array{name: string, title: ?string, phone: ?string, email: ?string, website: ?string, address: ?string, street: ?string, postal_code: ?string, district: ?string, city: ?string, tax_office: ?string, tax_number: ?string, logo: string} $profile */
        return $profile;
    }

    /**
     * "Bağdat Cad. No: 5\n34710 Kadıköy / İstanbul"; hepsi boşsa null.
     */
    public static function fullAddress(?string $street, ?string $postalCode, ?string $district, ?string $city): ?string
    {
        $place = implode(' / ', array_filter([$district, $city]));
        $line = trim(implode(' ', array_filter([$postalCode, $place])));
        $lines = array_filter([$street, $line !== '' ? $line : null]);

        return $lines === [] ? null : implode("\n", $lines);
    }

    /**
     * @param  class-string<City|District>  $model
     */
    private static function name(string $model, ?string $id): ?string
    {
        if ($id === null || $id === '') {
            return null;
        }

        $name = $model::query()->whereKey($id)->value('name');

        return is_string($name) && $name !== '' ? $name : null;
    }

    /**
     * Vergi dairesi ve numarası tek satır ("Kadıköy V.D. · 1234567890"); ikisi de boşsa null.
     */
    public static function taxLine(array $profile): ?string
    {
        $parts = array_filter([
            isset($profile['tax_office']) ? $profile['tax_office'].' V.D.' : null,
            $profile['tax_number'] ?? null,
        ]);

        return $parts === [] ? null : implode(' · ', $parts);
    }
}
