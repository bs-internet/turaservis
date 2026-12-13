<?php

declare(strict_types=1);

namespace App\Support\Service;

use App\Enums\Status;
use App\Models\Carrier;
use App\Models\Delivery;
use Closure;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

/**
 * Kargoyla gelen ve kargoyla gönderilen cihaz. Kargo ücretiyle ilgilenilmez:
 * yalnız firma (Tanımlamalar → Kargo Firmaları) ve takip numarası tutulur.
 *
 * - Geliş: kabulde "Kargoyla geldi" işareti; firma ve takip no isteğe bağlı.
 *   Kargoyla gelen cihazı getiren kişi olmaz (getiren künyesi temizlenir).
 * - Gönderim: teslimde "Kargoyla gönder"; firma ve takip no zorunlu, takip
 *   bağlantısı müşteriye giden teslim bildiriminde, fişte ve takip sayfasında.
 */
final class Cargo
{
    /**
     * Formlardaki firma seçimi: aktif firmalar, sırasıyla.
     *
     * @return list<array{id: string, name: string, tracking_url: ?string}>
     */
    public static function options(): array
    {
        return Carrier::query()
            ->active()
            ->ordered()
            ->orderBy('name')
            ->get(['id', 'name', 'tracking_url'])
            ->map(fn (Carrier $carrier): array => [
                'id' => $carrier->id,
                'name' => $carrier->name,
                'tracking_url' => $carrier->tracking_url,
            ])
            ->values()
            ->all();
    }

    /** Seçilebilir firma: silinmemiş ve aktif. */
    public static function existsRule(): Exists
    {
        return Rule::exists('carriers', 'id')->whereNull('deleted_at')->where('status', Status::Active->value);
    }

    /**
     * Kabul formunun kargo alanları.
     *
     * @return array<string, mixed>
     */
    public static function arrivalRules(?string $current = null): array
    {
        return [
            'arrived_by_cargo' => ['nullable', 'boolean'],
            // Kayıt düzenlenirken mevcut firma pasif / silinmiş olsa da kalabilir.
            'arrival_carrier_id' => ['nullable', 'uuid', function (string $attribute, mixed $value, Closure $fail) use ($current): void {
                if ($value === $current) {
                    return;
                }

                if (! Carrier::query()->active()->whereKey($value)->exists()) {
                    $fail('Seçilen kargo firması kullanılamıyor.');
                }
            }],
            'arrival_tracking_number' => ['nullable', 'string', 'max:64'],
        ];
    }

    /**
     * Teslim penceresinin kargo alanları.
     *
     * @return array<string, mixed>
     */
    public static function deliveryRules(): array
    {
        return [
            'method' => ['nullable', Rule::in([Delivery::HAND, Delivery::CARGO])],
            'carrier_id' => ['required_if:method,'.Delivery::CARGO, 'nullable', 'uuid', self::existsRule()],
            'tracking_number' => ['required_if:method,'.Delivery::CARGO, 'nullable', 'string', 'max:64'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function attributes(): array
    {
        return [
            'arrived_by_cargo' => 'kargoyla geldi',
            'arrival_carrier_id' => 'kargo firması',
            'arrival_tracking_number' => 'takip numarası',
            'method' => 'teslim şekli',
            'carrier_id' => 'kargo firması',
            'tracking_number' => 'takip numarası',
        ];
    }

    /**
     * Kabulün kargo alanları → kayda yazılacak değerler. Firma adı dondurulur.
     * Kargoyla geldiyse getiren künyesi boşaltılır.
     *
     * @param  array<string, mixed>  $data  doğrulanmış istek
     * @return array<string, mixed>
     */
    public static function arrival(array $data): array
    {
        $cargo = (bool) ($data['arrived_by_cargo'] ?? false);
        $carrier = $cargo && filled($data['arrival_carrier_id'] ?? null)
            ? Carrier::query()->withTrashed()->find($data['arrival_carrier_id'])
            : null;
        $number = $cargo ? trim((string) ($data['arrival_tracking_number'] ?? '')) : '';

        return [
            'arrived_by_cargo' => $cargo,
            'arrival_carrier_id' => $carrier?->id,
            'arrival_carrier_name' => $carrier?->name,
            'arrival_tracking_number' => $number === '' ? null : $number,
            ...($cargo ? ['dropoff_name' => null, 'dropoff_phone' => null, 'dropoff_relation' => null] : []),
        ];
    }

    /**
     * Teslimin kargo alanları → teslim tutanağına yazılacak değerler.
     *
     * @param  array<string, mixed>  $data  doğrulanmış istek
     * @return array{method: string, carrier_id: ?string, carrier_name: ?string, tracking_number: ?string}
     */
    public static function delivery(array $data): array
    {
        if (($data['method'] ?? Delivery::HAND) !== Delivery::CARGO) {
            return ['method' => Delivery::HAND, 'carrier_id' => null, 'carrier_name' => null, 'tracking_number' => null];
        }

        $carrier = Carrier::query()->findOrFail($data['carrier_id']);

        return [
            'method' => Delivery::CARGO,
            'carrier_id' => $carrier->id,
            'carrier_name' => $carrier->name,
            'tracking_number' => trim((string) $data['tracking_number']),
        ];
    }
}
