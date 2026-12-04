<?php

declare(strict_types=1);

namespace App\Http\Requests\Panel\Service;

use App\Enums\ServiceItemType;
use App\Rules\MoneyRule;
use Illuminate\Foundation\Http\FormRequest;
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
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = [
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
            'type' => 'kalem türü',
            'description' => 'açıklama',
            'quantity' => 'adet',
            'unit_price' => 'birim fiyat',
            'tax_rate' => 'KDV oranı',
        ];
    }
}
