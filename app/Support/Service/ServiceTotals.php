<?php

declare(strict_types=1);

namespace App\Support\Service;

use App\Models\ServiceRecord;
use App\Support\Money;

/**
 * Servis kaydının tutarlarını tek yerden hesaplar (kuruş).
 *
 * - Satır: adet × KDV hariç birim fiyat → ara toplam; KDV satırda dondurulan
 *   oranla hesaplanır.
 * - Kayıt: satırların toplamı; tahsil edilen = tahsilatların toplamı.
 *
 * Borç (`ServiceRecord::payable()`) varsayılan olarak kalem toplamıdır; bir
 * modül (ör. teklif) onaylanan tutarı `payable_amount` alanına dondurabilir.
 * Tutar kaynağını değiştirmek isteyen modül `service.totals.calculated`
 * kancasıyla hesaplanmış kayda müdahale eder.
 */
final class ServiceTotals
{
    /**
     * @return array{line_subtotal: int, line_tax: int, line_total: int}
     */
    public function line(string|float $quantity, int $unitPrice, string|float $taxRate): array
    {
        $subtotal = (int) round(((float) $quantity) * $unitPrice);
        $tax = Money::tax($subtotal, $taxRate);

        return [
            'line_subtotal' => $subtotal,
            'line_tax' => $tax,
            'line_total' => $subtotal + $tax,
        ];
    }

    public function recalculate(ServiceRecord $record): ServiceRecord
    {
        $items = $record->items()->get(['line_subtotal', 'line_tax', 'line_total']);

        $record->subtotal = (int) $items->sum('line_subtotal');
        $record->tax_total = (int) $items->sum('line_tax');
        $record->total = (int) $items->sum('line_total');
        $record->paid_total = (int) $record->payments()->sum('amount');

        hooks()->do('service.totals.calculated', $record);

        $record->save();

        return $record;
    }
}
