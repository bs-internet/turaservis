<?php

declare(strict_types=1);

namespace App\Http\Resources\Panel\Service;

use App\Models\ServiceRecord;
use App\Support\Phone\PhoneNumber;
use App\Support\Service\ItemAnnotations;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Servis kaydı (liste ve detay). Tutarlar kuruştur; ekranda `formatMinor`
 * ile biçimlenir. Detaya özgü ilişkiler yalnız yüklendiyse gelir.
 *
 * @mixin ServiceRecord
 */
class ServiceRecordResource extends JsonResource
{
    /** @var array<string, array{label: string, free: bool}>|null */
    private ?array $annotations = null;

    /**
     * Kalem notları, kayıt başına bir kez.
     *
     * @return array<string, array{label: string, free: bool}>
     */
    private function annotations(): array
    {
        return $this->annotations ??= ItemAnnotations::for($this->resource);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'status' => $this->whenLoaded('status', fn () => [
                'code' => $this->status->code,
                'name' => $this->statusLabel(),
                'color' => $this->status->color,
            ]),
            'is_closed' => $this->relationLoaded('status') ? $this->isClosed() : null,
            // Müşteri = hesap; iletişim bilgisi hesabın müşteri kullanıcısında.
            'customer' => $this->whenLoaded('customer', fn () => [
                'id' => $this->customer->id,
                'member_id' => $this->customer->member?->id,
                'name' => (string) ($this->customer->title ?? $this->customer->member?->name),
                'type' => $this->customer->type->value,
                'phone' => $this->customer->member?->phone,
                'phone_display' => PhoneNumber::format($this->customer->member?->phone),
                'email' => $this->customer->member?->email,
                'deleted' => $this->customer->member === null || $this->customer->member->trashed(),
            ]),
            'equipment' => $this->whenLoaded('equipment', fn () => [
                'id' => $this->equipment->id,
                'label' => $this->equipment->label(),
                'serial_no' => $this->equipment->serial_no,
                'category_id' => $this->equipment->equipment_category_id,
                'deleted' => $this->equipment->trashed(),
            ]),
            'complaint' => $this->complaint,
            'faults' => $this->faults ?? [],
            'damages' => $this->damages ?? [],
            'dropoff' => blank($this->dropoff_name) ? null : [
                'name' => $this->dropoff_name,
                'phone' => $this->dropoff_phone,
                'phone_display' => PhoneNumber::format($this->dropoff_phone),
                'relation' => $this->dropoff_relation,
            ],
            // Kargoyla geldiyse (firma adı dondurulmuş, takip no isteğe bağlı).
            'arrival' => $this->arrived_by_cargo ? [
                'carrier_id' => $this->arrival_carrier_id,
                'carrier' => $this->arrival_carrier_name,
                'tracking_number' => $this->arrival_tracking_number,
                'tracking_url' => $this->relationLoaded('arrivalCarrier') ? $this->arrivalTrackingLink() : null,
            ] : null,
            'accessories' => $this->accessories,
            // Takip sayfasının şifresi (yalnız panel; müşteriye fişte verilir).
            'tracking_code' => $this->tracking_code,
            'intake_note' => $this->intake_note,
            'received_at' => $this->received_at,
            'delivered_at' => $this->delivered_at,
            'cancelled_at' => $this->cancelled_at,
            'cancel_reason' => $this->cancel_reason,
            'received_by' => $this->whenLoaded('receiver', fn () => $this->receiver?->name),
            'subtotal' => $this->subtotal,
            'tax_total' => $this->tax_total,
            'total' => $this->total,
            'payable' => $this->payable(),
            'paid_total' => $this->paid_total,
            'balance' => $this->balance(),
            // Toplamdan düşülen (ücretsiz kalemler); ödenecek = toplam ise null.
            'deduction' => $this->whenLoaded('items', fn (): ?array => ItemAnnotations::deduction($this->resource, $this->annotations())),
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($item): array => [
                'id' => $item->id,
                'price_item_id' => $item->price_item_id,
                'type' => $item->type->value,
                'type_label' => $item->type->label(),
                'description' => $item->description,
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
                'tax_rate' => $item->tax_rate,
                'line_subtotal' => $item->line_subtotal,
                'line_tax' => $item->line_tax,
                'line_total' => $item->line_total,
                // Modül notu (service.items.annotations), ör. "Garanti kapsamında".
                'note' => $this->annotations()[$item->id]['label'] ?? null,
                'free' => $this->annotations()[$item->id]['free'] ?? false,
            ])->all()),
            'payments' => $this->whenLoaded('payments', fn () => $this->payments->map(fn ($payment): array => [
                'id' => $payment->id,
                'amount' => $payment->amount,
                'method' => $payment->method->value,
                'method_label' => $payment->method->label(),
                'paid_at' => $payment->paid_at,
                'received_by' => $payment->receiver?->name,
                'note' => $payment->note,
            ])->all()),
            'notes' => $this->whenLoaded('notes', fn () => $this->notes->map(fn ($note): array => [
                'id' => $note->id,
                'note' => $note->note,
                'user' => $note->user?->name,
                'created_at' => $note->created_at,
            ])->all()),
            // Arıza tespitleri, en yenisi önce (ilki geçerli tespit).
            'diagnoses' => $this->whenLoaded('diagnoses', fn () => $this->diagnoses->map(fn ($diagnosis): array => [
                'id' => $diagnosis->id,
                'revision' => $diagnosis->revision,
                'finding' => $diagnosis->finding,
                'work' => $diagnosis->work,
                'internal_note' => $diagnosis->internal_note,
                'user' => $diagnosis->user?->name,
                'created_at' => $diagnosis->created_at,
            ])->all()),
            'status_changes' => $this->whenLoaded('statusChanges', fn () => $this->statusChanges->map(fn ($change): array => [
                'id' => $change->id,
                'from_name' => $change->from_name,
                'to_code' => $change->to_code,
                'to_name' => $change->to_name,
                'note' => $change->note,
                'changed_by' => $change->changer?->name,
                'changed_at' => $change->changed_at,
            ])->all()),
            'delivery' => $this->whenLoaded('delivery', fn () => $this->delivery === null ? null : [
                'recipient_name' => $this->delivery->recipient_name,
                'recipient_phone' => PhoneNumber::format($this->delivery->recipient_phone),
                'recipient_relation' => $this->delivery->recipient_relation,
                'delivered_by' => $this->delivery->deliverer?->name,
                'delivered_at' => $this->delivery->delivered_at,
                'note' => $this->delivery->note,
                'cargo' => $this->delivery->byCargo() ? [
                    'carrier_id' => $this->delivery->carrier_id,
                    'carrier' => $this->delivery->carrier_name,
                    'tracking_number' => $this->delivery->tracking_number,
                    'tracking_url' => $this->delivery->relationLoaded('carrier') ? $this->delivery->trackingLink() : null,
                ] : null,
            ]),
        ];
    }
}
