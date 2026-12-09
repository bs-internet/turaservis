<?php

declare(strict_types=1);

namespace App\Http\Requests\Panel\Service;

use App\Enums\PaymentMethod;
use App\Rules\MoneyRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RecordPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'amount' => ['required', new MoneyRule(allowZero: false)],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'amount' => 'tutar',
            'method' => 'ödeme yöntemi',
            'note' => 'not',
        ];
    }
}
