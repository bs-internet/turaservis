<?php

declare(strict_types=1);

namespace App\Http\Requests\Panel\Service;

use App\Enums\PaymentMethod;
use App\Rules\MoneyRule;
use App\Rules\PhoneNumberRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DeliverServiceRequest extends FormRequest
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
        $rules = [
            'recipient_name' => ['required', 'string', 'max:255'],
            'recipient_phone' => ['nullable', 'string', 'max:32', new PhoneNumberRule],
            'recipient_relation' => ['nullable', 'string', 'max:64'],
            'note' => ['nullable', 'string', 'max:1000'],
            // Teslimde alınan ödeme: kalan borç unutulmasın diye teslim penceresinde sorulur.
            'payment_amount' => ['nullable', new MoneyRule],
            'payment_method' => ['nullable', Rule::enum(PaymentMethod::class)],
            // Kalan borç olduğu hâlde teslim (ödeme sonra alınacak): bilerek işaretlenir.
            'unpaid' => ['nullable', 'boolean'],
        ];

        // Modüller teslim penceresine alan ekler (`extensions.{modül}.*`); doğrulanan
        // veri ServiceDeliveredEvent ile modüle ulaşır.
        /** @var array<string, mixed> $rules */
        $rules = hooks()->apply('service.deliver.rules', $rules, $this);

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'recipient_name' => 'teslim alan',
            'recipient_phone' => 'teslim alanın telefonu',
            'recipient_relation' => 'yakınlık',
            'note' => 'not',
            'payment_amount' => 'alınan ödeme',
            'payment_method' => 'ödeme yöntemi',
        ];
    }
}
