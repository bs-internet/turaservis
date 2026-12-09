<?php

declare(strict_types=1);

namespace App\Http\Requests\Panel\Settings\General;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Kurumsal bilgiler: kabul / teslim fişinde, takip sayfasında ve müşteri
 * e-postalarında görünen işletme iletişim bilgileri ve fiş alt notu.
 */
class UpdateBusinessSettingsRequest extends FormRequest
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
            'business_name' => ['nullable', 'string', 'max:255'],
            'business_title' => ['nullable', 'string', 'max:500'],
            'business_phone' => ['nullable', 'string', 'max:64'],
            'business_email' => ['nullable', 'email', 'max:255'],
            'business_website' => ['nullable', 'string', 'max:255', 'regex:/^(https?:\/\/)?[^\s\/]+\.[^\s]{2,}$/i'],
            'business_address' => ['nullable', 'string', 'max:500'],
            'business_city_id' => ['nullable', 'uuid', Rule::exists('cities', 'id')],
            'business_district_id' => ['nullable', 'uuid', Rule::exists('districts', 'id')->where('city_id', $this->input('business_city_id'))],
            'business_postal_code' => ['nullable', 'string', 'regex:/^\d{5}$/'],
            'business_tax_office' => ['nullable', 'string', 'max:100'],
            'business_tax_number' => ['nullable', 'string', 'regex:/^\d{10,11}$/'],
            'receipt_terms' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'business_website.regex' => 'Web adresi geçerli değil (ör. www.ornekservis.com).',
            'business_tax_number.regex' => 'Vergi numarası 10, TC kimlik numarası 11 haneli olmalı.',
            'business_postal_code.regex' => 'Posta kodu 5 haneli olmalı.',
        ];
    }

    protected function prepareForValidation(): void
    {
        // Boşluklu yazılan vergi numarası (ör. "123 456 7890") kabul edilir.
        if (is_string($this->input('business_tax_number'))) {
            $this->merge(['business_tax_number' => preg_replace('/\s+/', '', $this->input('business_tax_number'))]);
        }

        if (is_string($this->input('business_postal_code'))) {
            $this->merge(['business_postal_code' => preg_replace('/\s+/', '', $this->input('business_postal_code'))]);
        }

        // İl kaldırılınca ilçe de boşalır.
        if (blank($this->input('business_city_id'))) {
            $this->merge(['business_city_id' => null, 'business_district_id' => null]);
        }
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'business_name' => 'firma adı',
            'business_title' => 'ticari ünvan',
            'business_phone' => 'telefon',
            'business_email' => 'e-posta',
            'business_website' => 'web adresi',
            'business_address' => 'açık adres',
            'business_city_id' => 'il',
            'business_district_id' => 'ilçe',
            'business_postal_code' => 'posta kodu',
            'business_tax_office' => 'vergi dairesi',
            'business_tax_number' => 'vergi / TC kimlik no',
            'receipt_terms' => 'fiş alt notu',
        ];
    }
}
