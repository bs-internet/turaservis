<?php

declare(strict_types=1);

namespace App\Services\Panel\Service;

use App\Enums\PaymentMethod;
use App\Enums\ServiceItemType;
use App\Enums\ServiceStatusCode;
use App\Events\Panel\Service\PaymentRecordedEvent;
use App\Events\Panel\Service\PaymentRemovedEvent;
use App\Events\Panel\Service\ServiceItemAddedEvent;
use App\Events\Panel\Service\ServiceItemRemovedEvent;
use App\Events\Panel\Service\ServiceItemUpdatedEvent;
use App\Exceptions\ServiceGuardException;
use App\Models\Payment;
use App\Models\ServiceItem;
use App\Models\ServiceRecord;
use App\Models\User;
use App\Support\Activity\AttributeChanges;
use App\Support\Money;
use App\Support\Service\ServiceTotals;
use App\Support\Service\ServiceTransitions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Servis kalemleri ve tahsilatları. Her yazımdan sonra kaydın toplamları
 * yeniden hesaplanır (ServiceTotals).
 *
 * Kalem yalnız iş sürerken eklenir / değişir (ServiceTransitions::itemBlocker); tahsilat teslimden sonra da
 * girilebilir (müşteri sonradan öder).
 */
class ServiceChargeService
{
    public function __construct(
        private readonly ServiceTotals $totals,
        private readonly ServiceRecordService $records,
        private readonly ServiceTransitions $transitions,
    ) {}

    /**
     * Tahsil edilen tutar borcun üstüne çıkamaz: kayıt tahsilattan sonra
     * işleme geri alınıp kalem silinirse / ucuzlatılırsa işlem geri alınır.
     */
    private function ensureCoversPayments(ServiceRecord $record): void
    {
        if ($record->paid_total > $record->payable()) {
            throw new ServiceGuardException('Tahsil edilen tutar ('.Money::format($record->paid_total).') servis toplamının üstüne çıkıyor; önce Ödemeler sekmesinden tahsilatı silin.');
        }
    }

    private function lockForItems(ServiceRecord $record, bool $system = false): void
    {
        $this->records->lock($record);

        // Sistem kalemi (modülün kendiliğinden eklediği, ör. kabulde servis ücreti)
        // akış kilidine takılmaz; kapanmış kayda yine eklenmez.
        if ($system) {
            $this->records->ensureOpen($record);

            return;
        }

        if (($blocker = $this->transitions->itemBlocker($record)) !== null) {
            throw new ServiceGuardException($blocker);
        }
    }

    /**
     * @param  array{price_item_id?: ?string, type: string, description: string, quantity: string|float, unit_price: string, tax_rate: string|float}  $data
     * @param  bool  $system  Modülün kendiliğinden eklediği kalem (akış kilidi uygulanmaz).
     */
    public function addItem(ServiceRecord $record, array $data, User $causer, bool $system = false): ServiceItem
    {
        return DB::transaction(function () use ($record, $data, $causer, $system): ServiceItem {
            $this->lockForItems($record, $system);
            $item = $record->items()->make($this->itemAttributes($data));
            $item->sort_order = (int) $record->items()->max('sort_order') + 1;
            $item->save();

            $this->totals->recalculate($record);
            $this->ensureCoversPayments($record);
            ServiceItemAddedEvent::dispatch($record, $item, $causer, $data);

            return $item;
        });
    }

    /**
     * @param  array{price_item_id?: ?string, type: string, description: string, quantity: string|float, unit_price: string, tax_rate: string|float}  $data
     */
    public function updateItem(ServiceRecord $record, ServiceItem $item, array $data, User $causer): void
    {
        DB::transaction(function () use ($record, $item, $data, $causer): void {
            $this->lockForItems($record);
            $item->fill($this->itemAttributes($data));
            // Tutarlar türevdir; birim fiyat kuruştan okunur hâle çevrilir.
            $changes = AttributeChanges::pending($item, ['line_subtotal', 'line_tax', 'line_total']);

            if (isset($changes['unit_price'])) {
                $changes['unit_price'] = [
                    'from' => Money::format((int) $item->getOriginal('unit_price')),
                    'to' => Money::format((int) $item->unit_price),
                ];
            }

            if ($item->isDirty()) {
                $item->save();
                $this->totals->recalculate($record);
                $this->ensureCoversPayments($record);
            }

            // Modül alanları değişmiş olabilir: kalemin kendisi değişmese de bildirilir.
            if ($item->wasChanged() || ! empty($data['extensions'])) {
                ServiceItemUpdatedEvent::dispatch($record, $item, $causer, $data, $changes);
            }
        });
    }

    /**
     * @param  bool  $system  Modülün kendiliğinden kaldırdığı kalem (akış kilidi uygulanmaz;
     *                        ör. müşteri teklifi reddedince yazılan işler kalkar).
     */
    public function removeItem(ServiceRecord $record, ServiceItem $item, User $causer, bool $system = false): void
    {
        DB::transaction(function () use ($record, $item, $causer, $system): void {
            $this->lockForItems($record, $system);
            $snapshot = $item->attributesToArray();
            $item->delete();

            $this->totals->recalculate($record);
            $this->ensureCoversPayments($record);
            ServiceItemRemovedEvent::dispatch($record, $item->description, $causer, $snapshot);
        });
    }

    /**
     * @param  array{amount: string, method: string, note?: ?string}  $data
     */
    public function recordPayment(ServiceRecord $record, array $data, User $causer): Payment
    {
        $amount = Money::toMinor($data['amount']);

        if ($amount <= 0) {
            throw new ServiceGuardException('Tahsilat tutarı sıfırdan büyük olmalı.');
        }

        return DB::transaction(function () use ($record, $data, $amount, $causer): Payment {
            $this->records->lock($record);

            $blocker = $this->paymentBlocker($record);

            if ($blocker !== null) {
                throw new ServiceGuardException($blocker);
            }

            // Fazla ödeme alınmaz: tahsilat en çok kalan borç kadardır.
            if ($amount > $record->balance()) {
                throw new ServiceGuardException($record->balance() > 0
                    ? 'Tahsilat kalan borçtan ('.Money::format($record->balance()).') fazla olamaz.'
                    : 'Bu servisin ödenecek borcu yok.');
            }

            /** @var Payment $payment */
            $payment = $record->payments()->create([
                'amount' => $amount,
                'method' => PaymentMethod::from($data['method']),
                'paid_at' => now(),
                'received_by' => $causer->id,
                'note' => $data['note'] ?? null,
            ]);

            $this->totals->recalculate($record);
            PaymentRecordedEvent::dispatch($record, $payment, $causer);

            return $payment;
        });
    }

    /**
     * Teslim: kalan borç unutulmasın diye teslim penceresinde ödeme sorulur.
     * Girilen tutar tahsilat olarak kaydedilir; yine de borç kalıyorsa teslim
     * ancak "ödeme sonra alınacak" (`unpaid`) işaretliyse yapılır.
     *
     * @param  array<string, mixed>  $data  DeliverServiceRequest::validated()
     */
    public function deliver(ServiceRecord $record, array $data, User $causer): void
    {
        $amount = Money::toMinor($data['payment_amount'] ?? null);

        DB::transaction(function () use ($record, $data, $amount, $causer): void {
            // Borç kilitli kayıttan okunur: aynı anda girilen / silinen tahsilat
            // kararı eski veriye dayandırmaz.
            $this->records->lock($record);
            $balance = $record->balance();

            if ($amount > $balance) {
                throw ValidationException::withMessages([
                    'payment_amount' => 'Ödeme kalan borçtan ('.Money::format($balance).') fazla olamaz.',
                ]);
            }

            $remaining = $balance - max($amount, 0);

            if ($remaining > 0 && ! (bool) ($data['unpaid'] ?? false)) {
                throw ValidationException::withMessages([
                    'payment_amount' => 'Kalan borç '.Money::format($remaining).'. Ödemeyi girin ya da “Ödeme sonra alınacak” kutusunu işaretleyin.',
                ]);
            }

            if ($amount > 0) {
                $this->recordPayment($record, [
                    'amount' => Money::toDecimal($amount),
                    'method' => $data['payment_method'] ?? PaymentMethod::Cash->value,
                    'note' => 'Teslimde alındı',
                ], $causer);
            }

            $this->records->deliver($record->refresh(), $data, $causer);
        });
    }

    /**
     * Tahsilat yalnız teslim edilecek (teslime hazır) ya da teslim edilmiş
     * kayıtta girilir; iş sürerken ödeme alınmaz. Girilemiyorsa nedeni.
     */
    public function paymentBlocker(ServiceRecord $record): ?string
    {
        if ($record->cancelled_at !== null) {
            return 'İptal edilmiş servise tahsilat girilemez.';
        }

        if ($record->delivered_at !== null) {
            return null;
        }

        $record->loadMissing('status');

        return $record->status?->code === ServiceStatusCode::Ready->value
            ? null
            : 'Tahsilat, cihaz teslime hazır olduğunda girilir.';
    }

    public function removePayment(ServiceRecord $record, Payment $payment, User $causer): void
    {
        DB::transaction(function () use ($record, $payment, $causer): void {
            $this->records->lock($record);

            // Teslim edilmiş / iptal edilmiş kaydın kasa geçmişi geriye dönük değişmez.
            if ($record->isClosed()) {
                throw new ServiceGuardException('Kapanmış servisin tahsilatı silinemez.');
            }

            $amount = $payment->amount;
            $payment->delete();

            $this->totals->recalculate($record);
            PaymentRemovedEvent::dispatch($record, $amount, $causer);
        });
    }

    /**
     * @param  array{price_item_id?: ?string, type: string, description: string, quantity: string|float, unit_price: string, tax_rate: string|float}  $data
     * @return array<string, mixed>
     */
    private function itemAttributes(array $data): array
    {
        $unitPrice = Money::toMinor($data['unit_price']);
        $quantity = (string) $data['quantity'];
        $taxRate = (string) $data['tax_rate'];

        return [
            // Fiyat listesinden seçildiyse bağ (iz); değerler yine kopyadır.
            // Güncellemede anahtar hiç gelmediyse (alanı bilmeyen API istemcisi)
            // mevcut bağ korunur; boş gelirse bağ kalkar.
            ...(array_key_exists('price_item_id', $data) ? ['price_item_id' => $data['price_item_id']] : []),
            'type' => ServiceItemType::from($data['type']),
            'description' => $data['description'],
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'tax_rate' => $taxRate,
            ...$this->totals->line($quantity, $unitPrice, $taxRate),
        ];
    }
}
