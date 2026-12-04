<?php

declare(strict_types=1);

namespace App\Http\Requests\Panel\Members;

use App\Enums\CustomerType;
use App\Models\User;
use App\Rules\PhoneNumberRule;
use App\Support\CustomFields\CustomFieldRegistry;
use App\Support\CustomFields\CustomFields;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Müşteri kartı (ekleme ve düzenleme). E-posta isteğe bağlıdır; üyelik
 * açılacaksa zorunludur.
 */
class SaveMemberRequest extends FormRequest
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
        /** @var User|null $user */
        $user = $this->route('user');
        $corporate = $this->input('type') === CustomerType::Corporate->value;

        $rules = [
            'type' => ['required', Rule::enum(CustomerType::class)],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32', new PhoneNumberRule],
            'email' => [
                $this->boolean('app_access') ? 'required' : 'nullable',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($user?->id),
            ],
            // Bireyselde TCKN (11 hane), kurumsalda VKN (10 hane).
            'tax_number' => ['nullable', 'string', $corporate ? 'digits:10' : 'digits:11'],
            'legal_name' => ['nullable', 'string', 'max:255'],
            'tax_office' => ['nullable', 'string', 'max:100'],
            'city_id' => ['nullable', 'uuid', Rule::exists('cities', 'id')],
            'district_id' => ['nullable', 'uuid', Rule::exists('districts', 'id')->where('city_id', $this->input('city_id'))],
            'address' => ['nullable', 'string', 'max:1000'],
            'postal_code' => ['nullable', 'string', 'regex:/^\d{5}$/'],
            'notes' => ['nullable', 'string', 'max:2000'],
            // Kurumsal müşterinin yetkili kişileri (bireyselde yok sayılır).
            'contacts' => ['nullable', 'array', 'max:20'],
            'contacts.*.name' => ['required', 'string', 'max:255'],
            'contacts.*.position' => ['nullable', 'string', 'max:100'],
            'contacts.*.email' => ['nullable', 'email', 'max:255'],
            'contacts.*.phone' => ['nullable', 'string', 'max:32', new PhoneNumberRule],
            // Yalnız eklemede: kayıtla birlikte üyelik aç ve davet gönder.
            'app_access' => ['nullable', 'boolean'],
            // Modül alanları (`extensions.{modül}.*`; kurallar customer.rules kancasıyla).
            'extensions' => ['nullable', 'array'],
            // Özel alanlar (Servis Tanımları → Özel Alanlar).
            ...CustomFields::rules(CustomFieldRegistry::CUSTOMER, null),
        ];

        /** @var array<string, mixed> $rules */
        $rules = hooks()->apply('customer.rules', $rules, $this, $user);

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $corporate = $this->input('type') === CustomerType::Corporate->value;

        return [
            'type' => 'müşteri türü',
            'name' => $corporate ? 'firma adı' : 'ad soyad',
            'legal_name' => 'ticari unvan',
            'phone' => 'telefon',
            'email' => 'e-posta',
            'tax_number' => $corporate ? 'vergi numarası' : 'TC kimlik numarası',
            'tax_office' => 'vergi dairesi',
            'city_id' => 'il',
            'district_id' => 'ilçe',
            'address' => 'adres',
            'postal_code' => 'posta kodu',
            'notes' => 'not',
            'contacts.*.name' => 'yetkili adı soyadı',
            'contacts.*.position' => 'yetkili görevi',
            'contacts.*.email' => 'yetkili e-postası',
            'contacts.*.phone' => 'yetkili telefonu',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.required' => 'Üyelik açmak için e-posta adresi gerekli.',
            'email.unique' => 'Bu e-posta adresi başka bir kayıtta kullanılıyor.',
        ];
    }
}
