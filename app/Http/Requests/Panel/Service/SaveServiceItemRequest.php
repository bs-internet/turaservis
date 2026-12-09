<?php

declare(strict_types=1);

namespace App\Http\Requests\Panel\Service;

use App\Enums\ServiceItemType;
use App\Enums\Status;
use App\Models\PriceItem;
use App\Models\ServiceItem;
use App\Rules\MoneyRule;
use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SaveServiceItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // "1,5" adet → "1.5"
        if (is_string($this->input('quantity'))) {
            $this->merge(['quantity' => str_replace(',', '.', $this->input('quantity'))]);
        }

        if ($this->input('price_item_id') === '') {
            $this->merge(['price_item_id' => null]);
        }

        // Fiyat listesinden seçilen kalem: gönderilmeyen alanlar listeden
        // dolar (API / MCP "şu kalemi 2 adet ekle" diyebilsin). Formda alanlar
        // zaten dolu gelir; kullanıcının değiştirdiği değer korunur.
        $priceItem = is_string($this->input('price_item_id')) && Str::isUuid($this->input('price_item_id'))
            ? PriceItem::query()->find($this->input('price_item_id'))
            : null;

        if ($priceItem !== null) {
            $defaults = [
                'type' => $priceItem->type->value,
                'description' => $priceItem->name,
                'quantity' => '1',
                'unit_price' => Money::toDecimal($priceItem->unit_price),
                'tax_rate' => (string) (float) $priceItem->tax_rate,
            ];

            foreach ($defaults as $key => $value) {
                if ($this->input($key) === null || $this->input($key) === '') {
                    $this->merge([$key => $value]);
                }
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var ServiceItem|null $item */
        $item = $this->route('item');

        $rules = [
            // Silinmiş ya da pasif fiyat listesi kalemi yeni kaleme seçilemez;
            // düzenlenen kalemin mevcut bağı ise korunur.
            'price_item_id' => ['nullable', 'uuid', $item?->price_item_id !== null && $this->input('price_item_id') === $item->price_item_id
                ? Rule::exists('price_items', 'id')
                : Rule::exists('price_items', 'id')->whereNull('deleted_at')->where('status', Status::Active->value)],
            'type' => ['required', Rule::enum(ServiceItemType::class)],
            'description' => ['required', 'string', 'max:255'],
            'quantity' => ['required', 'numeric', 'min:0.01', 'max:99999'],
            'unit_price' => ['required', new MoneyRule],
            'tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],
        ];

        // Modüller kalem formuna alan ekler (`extensions.{modül}.*`); doğrulanan
        // veri ServiceItemAddedEvent / ServiceItemUpdatedEvent ile modüle ulaşır.
        /** @var array<string, mixed> $rules */
        $rules = hooks()->apply('service.item.rules', $rules, $this);

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'price_item_id' => 'fiyat listesi kalemi',
            'type' => 'kalem türü',
            'description' => 'açıklama',
            'quantity' => 'adet',
            'unit_price' => 'birim fiyat',
            'tax_rate' => 'KDV oranı',
        ];
    }
}
