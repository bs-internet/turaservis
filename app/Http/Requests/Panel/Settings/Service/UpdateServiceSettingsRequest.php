<?php

declare(strict_types=1);

namespace App\Http\Requests\Panel\Settings\Service;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Genel Ayarlar → Servis Ayarları: servis numarası biçimi ve arıza tespiti
 * zorunluluğu.
 */
class UpdateServiceSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // Servis numarası biçimi: yeni kayıtlardan itibaren geçerli.
            'service_number_prefix' => ['nullable', 'string', 'regex:/^[A-Z0-9]{1,6}$/'],
            'service_number_year' => ['nullable', 'in:0,1'],
            'service_number_digits' => ['nullable', 'integer', 'between:4,8'],
            // '1' = arıza tespiti girilmemiş kayıt "Hazır"a geçmez.
            'require_diagnosis' => ['nullable', 'in:0,1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'service_number_prefix.regex' => 'Önek en çok 6 harf ya da rakam olmalı (Türkçe karakter ve boşluk olmadan).',
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('service_number_prefix'))) {
            $this->merge(['service_number_prefix' => strtoupper(trim($this->input('service_number_prefix')))]);
        }
    }
}
