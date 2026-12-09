<?php

declare(strict_types=1);

namespace App\Http\Requests\Panel\Settings\Service;

use App\Enums\ServiceItemType;
use App\Enums\Status;
use App\Models\PriceItem;
use App\Rules\MoneyRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SavePriceItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        foreach (['name', 'code'] as $key) {
            if (is_string($this->input($key))) {
                $this->merge([$key => trim(preg_replace('/\s+/u', ' ', $this->input($key)) ?? '')]);
            }
        }

        if ($this->input('code') === '') {
            $this->merge(['code' => null]);
        }

        if (is_string($this->input('tax_rate'))) {
            $this->merge(['tax_rate' => str_replace(',', '.', $this->input('tax_rate'))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var PriceItem|null $priceItem */
        $priceItem = $this->route('priceItem');

        return [
            'type' => ['required', Rule::enum(ServiceItemType::class)],
            // Aynı ad aynı türde bir kez.
            'name' => ['required', 'string', 'max:255', Rule::unique('price_items', 'name')
                ->ignore($priceItem?->id)
                ->where('type', $this->input('type'))
                ->whereNull('deleted_at')],
            'code' => ['nullable', 'string', 'max:64', Rule::unique('price_items', 'code')
                ->ignore($priceItem?->id)
                ->whereNull('deleted_at')],
            'unit_price' => ['required', new MoneyRule],
            'tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'status' => ['required', Rule::enum(Status::class)],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'type' => 'tür',
            'name' => 'ad',
            'code' => 'kod',
            'unit_price' => 'birim fiyat',
            'tax_rate' => 'KDV oranı',
            'status' => 'durum',
            'sort_order' => 'sıra',
        ];
    }
}
