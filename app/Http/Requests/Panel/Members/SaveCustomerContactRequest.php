<?php

declare(strict_types=1);

namespace App\Http\Requests\Panel\Members;

use App\Rules\PhoneNumberRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Kurumsal müşterinin yetkili kişisi (müşteri kartındaki yan panel).
 */
class SaveCustomerContactRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:255'],
            'position' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32', new PhoneNumberRule],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'ad soyad',
            'position' => 'görev',
            'email' => 'e-posta',
            'phone' => 'telefon',
        ];
    }
}
