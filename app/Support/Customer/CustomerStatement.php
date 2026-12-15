<?php

declare(strict_types=1);

namespace App\Support\Customer;

use App\Models\Account;
use App\Models\ServiceRecord;
use App\Support\BusinessProfile;
use App\Support\Money;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

/**
 * Müşterinin servis dökümü (PDF): seçili servisler, tümü, tarih aralığı,
 * ödenmiş ya da ödenmemiş servisler. Müşteri kartından e-postayla gönderilir
 * ya da indirilir.
 */
final class CustomerStatement
{
    public const SELECTED = 'selected';

    public const ALL = 'all';

    public const RANGE = 'range';

    public const PAID = 'paid';

    public const UNPAID = 'unpaid';

    public const SCOPES = [self::SELECTED, self::ALL, self::RANGE, self::PAID, self::UNPAID];

    /**
     * Süzgece uyan servis kayıtlarının kimlikleri (eski tarihten yeniye).
     * Kimlikler istek anında dondurulur; e-posta kuyrukta sonra hazırlansa da
     * aynı döküm gider.
     *
     * @param  array{scope: string, records?: list<string>, from?: ?string, to?: ?string}  $filters
     * @return list<string>
     */
    public static function recordIds(Account $account, array $filters): array
    {
        $balance = 'coalesce(payable_amount, total) - paid_total';

        /** @var list<string> $ids */
        $ids = $account->serviceRecords()
            ->when($filters['scope'] === self::SELECTED, fn (Builder $q) => $q->whereIn('id', $filters['records'] ?? []))
            ->when($filters['scope'] === self::RANGE, function (Builder $q) use ($filters): void {
                $q->when($filters['from'] ?? null, fn (Builder $q, string $from) => $q->where('received_at', '>=', CarbonImmutable::parse($from)->startOfDay()))
                    ->when($filters['to'] ?? null, fn (Builder $q, string $to) => $q->where('received_at', '<=', CarbonImmutable::parse($to)->endOfDay()));
            })
            // Ödenmiş / ödenmemiş: iptal edilen kayıt borç taşımaz, dökümde yer almaz.
            ->when($filters['scope'] === self::PAID, fn (Builder $q) => $q->whereNull('cancelled_at')->whereRaw("{$balance} <= 0"))
            ->when($filters['scope'] === self::UNPAID, fn (Builder $q) => $q->whereNull('cancelled_at')->whereRaw("{$balance} > 0"))
            ->orderBy('received_at')
            ->pluck('id')
            ->all();

        return $ids;
    }

    /** Süzgecin dökümde yazan açıklaması. */
    public static function label(array $filters): string
    {
        $date = fn (?string $value): string => $value ? CarbonImmutable::parse($value)->format('d.m.Y') : '…';

        return match ($filters['scope']) {
            self::SELECTED => 'Seçili servisler',
            self::RANGE => 'Tarih aralığı: '.$date($filters['from'] ?? null).' – '.$date($filters['to'] ?? null),
            self::PAID => 'Ödenmiş servisler',
            self::UNPAID => 'Ödenmemiş servisler',
            default => 'Tüm servisler',
        };
    }

    /**
     * @param  list<string>  $recordIds
     */
    public static function pdf(Account $account, array $recordIds, string $label): string
    {
        return Pdf::loadView('receipts.statement', self::document($account, $recordIds, $label))
            ->setPaper('a4')
            ->setOption('isFontSubsettingEnabled', true)
            ->output();
    }

    public static function filename(Account $account): string
    {
        return Str::slug((string) ($account->title ?: 'musteri')).'-servis-dokumu.pdf';
    }

    /**
     * @param  list<string>  $recordIds
     * @return array<string, mixed>
     */
    public static function document(Account $account, array $recordIds, string $label): array
    {
        $account->loadMissing('member');

        /** @var Collection<int, ServiceRecord> $records */
        $records = ServiceRecord::query()
            ->with(['status', 'cargoDelivery:id,service_record_id', 'equipment.brand:id,name', 'equipment.category:id,name'])
            ->whereIn('id', $recordIds)
            ->orderBy('received_at')
            ->get();

        $open = $records->whereNull('cancelled_at');

        return [
            'business' => BusinessProfile::toArray(),
            'customer' => [
                'name' => (string) ($account->title ?? $account->member?->name),
                'legal_name' => $account->legal_name,
                'tax_number' => $account->tax_number,
                'tax_office' => $account->tax_office,
            ],
            'label' => $label,
            'date' => now()->format('d.m.Y H:i'),
            'rows' => $records->map(fn (ServiceRecord $record): array => [
                'number' => $record->number,
                'date' => $record->received_at?->format('d.m.Y'),
                'equipment' => $record->equipment?->label(),
                'serial_no' => $record->equipment?->serial_no,
                'status' => $record->statusLabel(),
                'cancelled' => $record->cancelled_at !== null,
                'total' => Money::format($record->payable()),
                'paid' => Money::format($record->paid_total),
                'balance' => Money::format($record->cancelled_at === null ? $record->balance() : 0),
            ])->values()->all(),
            'totals' => [
                'total' => Money::format((int) $open->sum(fn (ServiceRecord $r): int => $r->payable())),
                'paid' => Money::format((int) $open->sum('paid_total')),
                'balance' => Money::format((int) $open->sum(fn (ServiceRecord $r): int => $r->balance())),
            ],
        ];
    }
}
