<?php

declare(strict_types=1);

namespace App\Http\Requests\Panel\Service;

use App\Enums\CustomerType;
use App\Models\Equipment;
use App\Rules\PhoneNumberRule;
use App\Support\CustomFields\CustomFieldRegistry;
use App\Support\CustomFields\CustomFields;
use App\Support\Service\Accessories;
use App\Support\Service\Cargo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Servis kayıtü cihaz üzerinden ilerler: seri no ile kayıtlı cihaz bulunursa
 * müşterisi cihazdan gelir (equipment_id); bulunamazsa yeni cihaz girilir,
 * müşteri seçilir ya da yeni eklenir. Seri no isteğe bağlıdır.
 *
 * Modüller kabul formuna alan ekleyebilir: `service.intake.rules` filtresi
 * doğrulama kurallarına dal ekler; doğrulanan veri ServiceRecordCreatedEvent
 * ile modüle ulaşır.
 */
class IntakeServiceRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $equipment = $this->input('equipment');

        if (is_array($equipment)) {
            $equipment['serial_no'] = Equipment::normalizeSerial($equipment['serial_no'] ?? null);
            $this->merge(['equipment' => $equipment]);
        }

        $this->merge([
            'accessories' => Accessories::normalize($this->input('accessories')),
            'faults' => Accessories::normalize($this->input('faults')),
            'damages' => Accessories::normalize($this->input('damages')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $newEquipment = blank($this->input('equipment_id'));
        // Kayıtlı cihazda müşteri cihazdan gelir; cihaz el değiştirdiyse
        // (devir) yeni sahibi seçilir ya da eklenir.
        $transfer = ! $newEquipment && $this->boolean('transfer');
        $pickCustomer = $newEquipment || $transfer;
        $newCustomer = $pickCustomer && blank($this->input('account_id'));

        $rules = [
            // Müşteri = hesap (Müşteriler ekranındaki kayıt).
            'account_id' => [$pickCustomer ? 'nullable' : 'prohibited', 'uuid', Rule::exists('accounts', 'id')],
            'transfer' => ['nullable', 'boolean'],
            'customer' => [$newCustomer ? 'required' : 'prohibited', 'array'],
            'customer.type' => [$newCustomer ? 'required' : 'nullable', Rule::enum(CustomerType::class)],
            'customer.name' => [$newCustomer ? 'required' : 'nullable', 'string', 'max:255'],
            'customer.phone' => ['nullable', 'string', 'max:32', new PhoneNumberRule],
            'customer.email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')],
            // Kurumsal yeni müşteri: unvan, vergi no ve cihazı getiren yetkili.
            'customer.legal_name' => ['nullable', 'string', 'max:255'],
            'customer.tax_number' => ['nullable', 'string', 'digits:10'],
            'customer.contact_name' => ['nullable', 'string', 'max:255'],
            'customer.contact_position' => ['nullable', 'string', 'max:100'],
            'customer.contact_phone' => ['nullable', 'string', 'max:32', new PhoneNumberRule],

            'equipment_id' => [
                'nullable',
                'uuid',
                Rule::exists('equipment', 'id')->whereNull('deleted_at'),
            ],
            'equipment' => [$newEquipment ? 'required' : 'prohibited', 'array'],
            'equipment.equipment_category_id' => ['nullable', 'uuid', Rule::exists('equipment_categories', 'id')->whereNull('deleted_at')],
            'equipment.equipment_brand_id' => ['nullable', 'uuid', Rule::exists('equipment_brands', 'id')->whereNull('deleted_at')],
            'equipment.model' => ['nullable', 'string', 'max:255'],
            // Kayıtlı seri yeni cihaz olarak girilemez; sorgulanıp seçilir.
            'equipment.serial_no' => ['nullable', 'string', 'max:255', Rule::unique('equipment', 'serial_no')],

            // Tanımlı arıza seçildiyse müşterinin anlatımı boş kalabilir.
            'complaint' => ['required_without:faults', 'nullable', 'string', 'max:2000'],
            'faults' => ['nullable', 'array', 'max:20'],
            'faults.*' => ['string', 'max:150'],
            'accessories' => ['nullable', 'array', 'max:20'],
            'accessories.*' => ['string', 'max:100'],
            // Cihazın kabuldeki hâli: tanımlı hasarlardan seçilir.
            'damages' => ['nullable', 'array', 'max:20'],
            'damages.*' => ['string', 'max:150'],
            // Cihazı müşteri dışında biri getirdiyse.
            'dropoff_name' => ['nullable', 'string', 'max:255'],
            'dropoff_phone' => ['nullable', 'string', 'max:32', new PhoneNumberRule],
            'dropoff_relation' => ['nullable', 'string', 'max:64'],
            // Cihaz kargoyla geldiyse: işaret, isteğe bağlı firma ve takip no.
            ...Cargo::arrivalRules(),
            // Kabulde çekilen fotoğraflar (ServicePhotoService::LIMIT içinde).
            'photos' => ['nullable', 'array', 'max:10'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'intake_note' => ['nullable', 'string', 'max:2000'],

            // Özel alanlar: servis kaydının, yeni cihazın ve yeni müşterinin.
            ...CustomFields::rules(CustomFieldRegistry::SERVICE, $this->categoryId()),
            ...($newEquipment ? CustomFields::rules(CustomFieldRegistry::EQUIPMENT, $this->categoryId(), 'equipment.custom_fields') : []),
            ...($newCustomer ? CustomFields::rules(CustomFieldRegistry::CUSTOMER, null, 'customer.custom_fields') : []),
        ];

        /** @var array<string, mixed> $rules */
        $rules = hooks()->apply('service.intake.rules', $rules, $this);

        return $rules;
    }

    /** Cihazın kategorisi: kayıtlı cihazınki ya da yeni cihaza seçilen. */
    public function categoryId(): ?string
    {
        if (filled($this->input('equipment_id'))) {
            return Equipment::query()->whereKey($this->input('equipment_id'))->value('equipment_category_id');
        }

        $category = data_get($this->input('equipment'), 'equipment_category_id');

        return is_string($category) && $category !== '' ? $category : null;
    }

    public function after(): array
    {
        return [
            function ($validator): void {
                $equipment = $this->input('equipment');

                // Yeni cihazda en az bir tanıtıcı bilgi olmalı.
                if (is_array($equipment) && blank($equipment['equipment_category_id'] ?? null)
                    && blank($equipment['equipment_brand_id'] ?? null) && blank($equipment['model'] ?? null)
                    && blank($equipment['serial_no'] ?? null)) {
                    $validator->errors()->add('equipment.model', 'Cihazın kategori, marka, model ya da seri numarasından en az birini girin.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'complaint.required_without' => 'Arızayı yazın ya da tanımlı arızalardan seçin.',
            'equipment.serial_no.unique' => 'Bu seri numaralı cihaz zaten kayıtlı. Seri no ile arayıp listeden seçin.',
            'account_id.prohibited' => 'Kayıtlı cihazın müşterisi cihazdan gelir; cihaz el değiştirdiyse "Cihaz el değiştirdi"yi seçin.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'damages' => 'hasarlar',
            'damages.*' => 'hasar',
            'dropoff_name' => 'getiren kişinin adı',
            'dropoff_phone' => 'getiren kişinin telefonu',
            'dropoff_relation' => 'yakınlığı',
            ...Cargo::attributes(),
            ...CustomFields::attributes(CustomFieldRegistry::SERVICE, $this->categoryId()),
            ...CustomFields::attributes(CustomFieldRegistry::EQUIPMENT, $this->categoryId(), 'equipment.custom_fields'),
            ...CustomFields::attributes(CustomFieldRegistry::CUSTOMER, null, 'customer.custom_fields'),
            'account_id' => 'müşteri',
            'customer' => 'müşteri',
            'customer.type' => 'müşteri türü',
            'customer.name' => 'müşteri adı',
            'customer.phone' => 'telefon',
            'customer.legal_name' => 'ticari unvan',
            'customer.tax_number' => 'vergi numarası',
            'customer.contact_name' => 'yetkili adı soyadı',
            'customer.contact_position' => 'yetkili görevi',
            'customer.contact_phone' => 'yetkili telefonu',
            'customer.email' => 'e-posta',
            'equipment_id' => 'cihaz',
            'equipment' => 'cihaz',
            'equipment.equipment_category_id' => 'kategori',
            'equipment.equipment_brand_id' => 'marka',
            'equipment.model' => 'model',
            'equipment.serial_no' => 'seri numarası',
            'complaint' => 'arıza / şikâyet',
            'faults' => 'tanımlı arızalar',
            'faults.*' => 'arıza',
            'accessories' => 'aksesuarlar',
            'accessories.*' => 'aksesuar',
            'photos' => 'fotoğraflar',
            'photos.*' => 'fotoğraf',
            'intake_note' => 'kayıt notu',
        ];
    }
}
