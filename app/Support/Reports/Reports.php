<?php

declare(strict_types=1);

namespace App\Support\Reports;

use App\Enums\PaymentMethod;
use App\Models\Equipment;
use App\Models\EquipmentBrand;
use App\Models\EquipmentCategory;
use App\Models\Payment;
use App\Models\ServiceRecord;
use App\Support\Phone\PhoneNumber;
use App\Support\Registry\ExtensionRegistry;
use App\Support\Service\ItemAnnotations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Raporlar ve kasa: panel (Inertia) ve API aynı veriyi kullanır. Tutarlar
 * kuruş. Bütün sorgular modül kayıt kapsamından geçer (ör. Ekip: teknisyen
 * yalnız kendi kayıtları; ExtensionRegistry::applyScope). Fatura ve muhasebe
 * kapsam dışı.
 */
final class Reports
{
    public function __construct(private readonly ExtensionRegistry $extensions) {}

    /**
     * Özet: dönemde açılan / teslim edilen / iptal edilen kayıt, ciro (teslim
     * edilen kayıtların tutarı), tahsilat, ortalama teslim süresi; bugünkü açık
     * servis ve alacak; sık arızalar, kategori ve marka dağılımı, ödeme yöntemleri.
     *
     * @return array<string, mixed>
     */
    public function overview(Request $request, ReportPeriod $period): array
    {
        $records = fn (): Builder => $this->records($request);
        $between = [$period->from, $period->to];

        $delivered = $records()->whereBetween('delivered_at', $between)->get(['id', 'total', 'subtotal', 'payable_amount', 'received_at', 'delivered_at']);
        $days = $delivered->map(fn (ServiceRecord $record): float => $record->received_at !== null && $record->delivered_at !== null
            ? $record->received_at->diffInMinutes($record->delivered_at) / 1440
            : 0.0);

        $received = $records()->whereBetween('received_at', $between)->get(['id', 'equipment_id', 'faults']);
        $methods = $this->methodTotals($this->payments($request)->whereBetween('paid_at', $between));

        return [
            'stats' => [
                'received' => $received->count(),
                'delivered' => $delivered->count(),
                'cancelled' => $records()->whereBetween('cancelled_at', $between)->count(),
                // Ciro = müşterinin ödeyeceği (ücretsiz kalemler, ör. garanti, düşülür).
                'revenue' => (int) $delivered->sum(fn (ServiceRecord $record): int => $record->payable()),
                'revenue_net' => (int) $delivered->sum(fn (ServiceRecord $record): int => $this->payableNet($record)),
                'collected' => array_sum(array_column($methods, 'amount')),
                'average_days' => $days->isEmpty() ? null : round((float) $days->avg(), 1),
                'open' => $records()->open()->count(),
                'receivable' => $this->receivableTotal($records()),
            ],
            'methods' => $methods,
            'faults' => $this->topFaults($received),
            'categories' => $this->distribution($received, 'equipment_category_id'),
            'brands' => $this->distribution($received, 'equipment_brand_id'),
        ];
    }

    /**
     * Müşterinin ödeyeceğinin KDV hariç kısmı: ücretsiz kalemlerin (kalem
     * notu `free`) ara toplamı düşülür. Düşülen tutar ücretsiz kaleme
     * bağlanamıyorsa kaydın KDV oranıyla orantılanır.
     */
    private function payableNet(ServiceRecord $record): int
    {
        if ($record->payable() >= $record->total) {
            return $record->subtotal;
        }

        $free = array_keys(array_filter(ItemAnnotations::for($record), fn (array $annotation): bool => $annotation['free']));

        if ($free === []) {
            return $record->total > 0 ? (int) round($record->subtotal * $record->payable() / $record->total) : 0;
        }

        return max(0, $record->subtotal - (int) $record->items()->whereIn('id', $free)->sum('line_subtotal'));
    }

    /**
     * Kasa: dönemdeki tahsilatlar (yeni önce) ve yönteme göre toplamlar.
     *
     * @return array{totals: list<array{method: string, label: string, count: int, amount: int}>, total: int, payments: LengthAwarePaginator<int, array<string, mixed>>}
     */
    public function cash(Request $request, ReportPeriod $period, ?string $method): array
    {
        $method = PaymentMethod::tryFrom((string) $method);
        $query = fn (): Builder => $this->payments($request)
            ->whereBetween('paid_at', [$period->from, $period->to])
            ->when($method !== null, fn (Builder $query) => $query->where('method', $method?->value));

        $totals = $this->methodTotals($query());

        $payments = $query()
            ->with(['serviceRecord:id,number,account_id', 'serviceRecord.customer.member', 'receiver:id,name'])
            ->latest('paid_at')
            ->latest('id')
            ->paginate(50)
            ->withQueryString()
            ->through(fn (Payment $payment): array => [
                'id' => $payment->id,
                'paid_at' => $payment->paid_at->toIso8601String(),
                'record' => [
                    'id' => $payment->service_record_id,
                    'number' => $payment->serviceRecord?->number,
                ],
                'customer' => $this->customerName($payment->serviceRecord),
                'method' => $payment->method->value,
                'method_label' => $payment->method->label(),
                'amount' => $payment->amount,
                'received_by' => $payment->receiver?->name,
                'note' => $payment->note,
            ]);

        return [
            'totals' => $totals,
            'total' => array_sum(array_column($totals, 'amount')),
            'payments' => $payments,
        ];
    }

    /**
     * Alacaklar: iptal edilmemiş, kalan borcu olan kayıtlar (en eski önce).
     * `state`: delivered (teslim edilmiş, borçlu çıkmış) | open (serviste) | boş (hepsi).
     *
     * @return array{total: int, count: int, records: LengthAwarePaginator<int, array<string, mixed>>}
     */
    public function receivables(Request $request, ?string $state): array
    {
        $query = fn (): Builder => $this->records($request)
            ->whereNull('cancelled_at')
            ->whereRaw('coalesce(payable_amount, total) > paid_total')
            ->when($state === 'delivered', fn (Builder $query) => $query->whereNotNull('delivered_at'))
            ->when($state === 'open', fn (Builder $query) => $query->whereNull('delivered_at'));

        $records = $query()
            ->with(['status', 'cargoDelivery:id,service_record_id', 'customer.member'])
            ->oldest('received_at')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (ServiceRecord $record): array => [
                'id' => $record->id,
                'number' => $record->number,
                'status' => ['name' => $record->statusLabel(), 'color' => $record->status?->color],
                'customer' => $this->customerName($record),
                'phone' => PhoneNumber::format($record->customer?->member?->phone),
                'received_at' => $record->received_at?->toIso8601String(),
                'delivered_at' => $record->delivered_at?->toIso8601String(),
                'payable' => $record->payable(),
                'paid' => $record->paid_total,
                'balance' => $record->balance(),
            ]);

        return [
            'total' => $this->receivableTotal($query()),
            'count' => $query()->count(),
            'records' => $records,
        ];
    }

    /** @return Builder<ServiceRecord> */
    private function records(Request $request): Builder
    {
        return $this->extensions->applyScope('service', ServiceRecord::query(), $request);
    }

    /** @return Builder<Payment> */
    private function payments(Request $request): Builder
    {
        return Payment::query()->whereHas('serviceRecord', fn (Builder $query) => $this->extensions->applyScope('service', $query, $request));
    }

    /**
     * @param  Builder<ServiceRecord>  $query
     */
    private function receivableTotal(Builder $query): int
    {
        return (int) $query
            ->whereNull('cancelled_at')
            ->whereRaw('coalesce(payable_amount, total) > paid_total')
            ->selectRaw('coalesce(sum(coalesce(payable_amount, total) - paid_total), 0) as aggregate')
            ->value('aggregate');
    }

    /**
     * Her ödeme yöntemi için adet ve toplam (hiç tahsilat olmayan yöntem de, sıfırla).
     *
     * @param  Builder<Payment>  $query
     * @return list<array{method: string, label: string, count: int, amount: int}>
     */
    private function methodTotals(Builder $query): array
    {
        $rows = $query->toBase()
            ->selectRaw('method, count(*) as aggregate_count, coalesce(sum(amount), 0) as aggregate_amount')
            ->groupBy('method')
            ->get()
            ->keyBy('method');

        return array_map(fn (PaymentMethod $method): array => [
            'method' => $method->value,
            'label' => $method->label(),
            'count' => (int) ($rows[$method->value]->aggregate_count ?? 0),
            'amount' => (int) ($rows[$method->value]->aggregate_amount ?? 0),
        ], PaymentMethod::cases());
    }

    /**
     * Dönemde açılan kayıtlarda en sık seçilen tanımlı arızalar.
     *
     * @param  Collection<int, ServiceRecord>  $records
     * @return list<array{label: string, count: int}>
     */
    private function topFaults(Collection $records, int $limit = 10): array
    {
        return $records
            ->flatMap(fn (ServiceRecord $record): array => (array) ($record->faults ?? []))
            ->filter(fn (mixed $fault): bool => is_string($fault) && $fault !== '')
            ->countBy()
            ->sortDesc()
            ->take($limit)
            ->map(fn (int $count, string $label): array => ['label' => $label, 'count' => $count])
            ->values()
            ->all();
    }

    /**
     * Dönemde açılan kayıtların cihaz kategorisine / markasına göre dağılımı.
     *
     * @param  Collection<int, ServiceRecord>  $records
     * @return list<array{label: string, count: int}>
     */
    private function distribution(Collection $records, string $column, int $limit = 10): array
    {
        $equipment = Equipment::query()
            ->whereIn('id', $records->pluck('equipment_id')->filter()->unique()->values())
            ->pluck($column, 'id');

        $counts = $records
            ->map(fn (ServiceRecord $record): string => (string) ($equipment[$record->equipment_id] ?? ''))
            ->countBy();

        $ids = $counts->keys()->filter()->values();
        $labels = $column === 'equipment_category_id'
            ? EquipmentCategory::query()->with('parent:id,name')->whereIn('id', $ids)->get()->mapWithKeys(fn (EquipmentCategory $category): array => [$category->id => $category->fullName()])
            : EquipmentBrand::query()->whereIn('id', $ids)->pluck('name', 'id');

        return $counts
            ->sortDesc()
            ->take($limit)
            ->map(fn (int $count, string $id): array => ['label' => $id === '' ? 'Belirtilmemiş' : (string) ($labels[$id] ?? 'Silinmiş'), 'count' => $count])
            ->values()
            ->all();
    }

    private function customerName(?ServiceRecord $record): ?string
    {
        if ($record === null) {
            return null;
        }

        return $record->customer?->title ?? $record->customer?->member?->name;
    }
}
