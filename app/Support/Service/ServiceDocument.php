<?php

declare(strict_types=1);

namespace App\Support\Service;

use App\Models\ServiceItem;
use App\Models\ServiceRecord;
use App\Models\ServiceStatusChange;
use App\Models\Setting;
use App\Support\BusinessProfile;
use App\Support\CustomFields\CustomFieldRegistry;
use App\Support\CustomFields\CustomFields;
use App\Support\Money;
use App\Support\Phone\PhoneNumber;

/**
 * Kabul/teslim fişinin ve takip sayfasının ortak içeriği.
 *
 * Takip sayfası bu içerikten fazlasını göstermez: iç notlar (tespitin iç
 * notu dahil), tahsilat ayrıntısı ve personel adları burada yoktur.
 *
 * Modüller bölüm ekler:
 * - `service.receipt.sections` (fiş) ve `service.tracking.sections` (takip)
 *   filtreleri; her bölüm `['title' => string, 'rows' => [['label', 'value']], 'text' => ?string]`,
 *   isteğe bağlı `'image' => ['src' => 'data:image/png;base64,…', 'alt' => string]`
 *   (ör. müşteri imzası). Görsel yalnız gömülü PNG / JPEG olabilir (dış adres
 *   PDF'te sunucuya istek attırmasın); başkası bölümden atılır.
 */
final class ServiceDocument
{
    public const INTAKE = 'intake';

    public const DELIVERY = 'delivery';

    public const TRACKING = 'tracking';

    /**
     * @return array<string, mixed>
     */
    public static function make(ServiceRecord $record, string $kind): array
    {
        $record->loadMissing([
            'status',
            'customer.member',
            'equipment.brand:id,name',
            'equipment.category.parent:id,name',
            'items',
            'delivery.carrier',
            'diagnosis',
        ]);

        $settings = Setting::allCached();
        $business = BusinessProfile::toArray();
        $member = $record->customer?->member;
        $phone = PhoneNumber::format($member?->phone);
        $showCharges = $kind !== self::INTAKE && $record->items->isNotEmpty();
        $annotations = $showCharges ? ItemAnnotations::for($record) : [];
        $deduction = $showCharges ? ItemAnnotations::deduction($record, $annotations) : null;

        // Müşteriye gösterilen özel alanlar (cihaz + servis kaydı) ilk bölüm.
        $custom = array_map(
            fn (array $row): array => [$row['label'], $row['value']],
            [
                ...($record->equipment === null ? [] : CustomFields::display(CustomFieldRegistry::EQUIPMENT, $record->equipment->id, customerOnly: true)),
                ...CustomFields::display(CustomFieldRegistry::SERVICE, $record->id, customerOnly: true),
            ],
        );

        $sections = hooks()->apply(
            $kind === self::TRACKING ? 'service.tracking.sections' : 'service.receipt.sections',
            [],
            $record,
            $kind,
        );

        return [
            'kind' => $kind,
            'business' => [
                ...$business,
                'tax_line' => BusinessProfile::taxLine($business),
                'terms' => $settings['receipt_terms'] ?? null,
            ],
            'number' => $record->number,
            'status' => [
                'code' => $record->status?->code,
                'name' => $record->statusLabel(),
                'color' => $record->status?->color,
            ],
            'received_at' => $record->received_at?->toIso8601String(),
            'delivered_at' => $record->delivered_at?->toIso8601String(),
            'cancelled_at' => $record->cancelled_at?->toIso8601String(),
            'customer' => [
                'name' => (string) ($record->customer?->title ?? $member?->name),
                // Kurumsal müşterinin ticari unvanı (fişte adın altında); takip sayfasında yok.
                'legal_name' => $kind === self::TRACKING ? null : $record->customer?->legal_name,
                // Takip bağlantısı taşıyıcı yetki: telefon maskelenir.
                'phone' => $kind === self::TRACKING ? self::maskPhone($phone) : $phone,
            ],
            'equipment' => [
                'label' => $record->equipment?->label(),
                'serial_no' => $record->equipment?->serial_no,
            ],
            'complaint' => $record->complaint,
            // Seçilen tanımlı arızalar: "Ekran kırık, Şarj olmuyor".
            'faults' => Faults::line($record->faults),
            // Cihazın kabuldeki hâli (tanımlı hasarlar).
            'damages' => Faults::line($record->damages),
            // Cihaz kargoyla geldiyse (firma ve takip no isteğe bağlı).
            'arrival' => $record->arrived_by_cargo ? [
                'carrier' => $record->arrival_carrier_name,
                'tracking_number' => $record->arrival_tracking_number,
            ] : null,
            // Cihazı getiren (müşteri değilse); takip sayfasında yok.
            'dropoff' => $kind === self::TRACKING || blank($record->dropoff_name) ? null : [
                'name' => $record->dropoff_name,
                'relation' => $record->dropoff_relation,
                'phone' => PhoneNumber::format($record->dropoff_phone),
            ],
            'accessories' => Accessories::line($record->accessories),
            'intake_note' => $record->intake_note,
            // Arıza tespiti: bulgu ve yapılacak iş (iç not hiçbir zaman çıkmaz).
            // Kabul fişi tespitten öncedir; orada yer almaz.
            'diagnosis' => $kind === self::INTAKE || $record->diagnosis === null ? null : [
                'finding' => $record->diagnosis->finding,
                'work' => $record->diagnosis->work,
            ],
            // Ücretsiz kalem (modül notu, ör. "Garanti kapsamında") müşteriye 0 yazılır.
            'items' => $showCharges ? $record->items->map(fn (ServiceItem $item): array => [
                'type' => $item->type->label(),
                'description' => $item->description,
                'note' => $annotations[$item->id]['label'] ?? null,
                'free' => $annotations[$item->id]['free'] ?? false,
                'quantity' => rtrim(rtrim((string) $item->quantity, '0'), '.'),
                'tax_rate' => rtrim(rtrim((string) $item->tax_rate, '0'), '.'),
                'line_total' => Money::format(($annotations[$item->id]['free'] ?? false) ? 0 : $item->line_total),
            ])->values()->all() : [],
            'totals' => $showCharges ? [
                'subtotal' => Money::format($record->subtotal),
                'tax_total' => Money::format($record->tax_total),
                // Toplamdan düşülen (ücretsiz kalemler); "Toplam" ödenecek tutardır.
                'deduction' => $deduction === null ? null : [
                    'label' => $deduction['label'],
                    'amount' => Money::format(-$deduction['amount']),
                ],
                'total' => Money::format($record->payable()),
                'paid' => Money::format($record->paid_total),
                'balance' => Money::format($record->balance()),
                'has_balance' => $record->balance() > 0,
            ] : null,
            'delivery' => $record->delivery === null ? null : [
                'recipient_name' => $kind === self::TRACKING ? null : $record->delivery->recipient_name,
                'recipient_relation' => $record->delivery->recipient_relation,
                'delivered_at' => $record->delivery->delivered_at?->toIso8601String(),
                // Kargoyla gönderildiyse firma, takip no ve takip bağlantısı.
                'cargo' => $record->delivery->byCargo() ? [
                    'carrier' => $record->delivery->carrier_name,
                    'tracking_number' => $record->delivery->tracking_number,
                    'tracking_url' => $record->delivery->trackingLink(),
                ] : null,
            ],
            'sections' => [
                ...($custom === [] ? [] : [['title' => 'Ek bilgiler', 'rows' => $custom, 'text' => null]]),
                ...array_map(self::section(...), array_values($sections)),
            ],
        ];
    }

    /**
     * Modül bölümü: görsel yalnız gömülü PNG / JPEG ise kalır.
     *
     * @param  array<string, mixed>  $section
     * @return array<string, mixed>
     */
    private static function section(array $section): array
    {
        $src = $section['image']['src'] ?? null;

        if (! is_string($src) || preg_match('#^data:image/(png|jpeg);base64,[A-Za-z0-9+/=]+$#', $src) !== 1) {
            unset($section['image']);

            return $section;
        }

        $section['image'] = ['src' => $src, 'alt' => (string) ($section['image']['alt'] ?? $section['title'] ?? '')];

        return $section;
    }

    /**
     * Müşteriye gösterilen durum geçmişi: yalnız durum adı ve zamanı.
     *
     * @return list<array{name: string, at: ?string}>
     */
    public static function history(ServiceRecord $record): array
    {
        return $record->statusChanges()
            ->orderBy('changed_at')
            ->get(['to_name', 'changed_at'])
            ->map(fn (ServiceStatusChange $change): array => [
                'name' => (string) $change->to_name,
                'at' => $change->changed_at?->toIso8601String(),
            ])
            ->values()
            ->all();
    }

    private static function maskPhone(?string $phone): ?string
    {
        if ($phone === null) {
            return null;
        }

        $digits = preg_replace('/\D/', '', $phone) ?? '';

        return strlen($digits) < 4 ? null : '••• ••• '.substr($digits, -4, 2).' '.substr($digits, -2);
    }
}
