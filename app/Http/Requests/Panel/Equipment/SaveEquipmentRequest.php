<?php

declare(strict_types=1);

namespace App\Http\Requests\Panel\Equipment;

use App\Models\Equipment;
use App\Support\CustomFields\CustomFieldRegistry;
use App\Support\CustomFields\CustomFields;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveEquipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['serial_no' => Equipment::normalizeSerial($this->input('serial_no'))]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Equipment|null $equipment */
        $equipment = $this->route('equipment');

        $rules = [
            // Sahip yalnız oluştururken seçilir; değişikliği kabuldeki devirle olur.
            'account_id' => [$equipment === null ? 'required' : 'nullable', 'uuid', Rule::exists('accounts', 'id')],
            'equipment_category_id' => ['nullable', 'uuid', Rule::exists('equipment_categories', 'id')->whereNull('deleted_at')],
            'equipment_brand_id' => ['nullable', 'uuid', Rule::exists('equipment_brands', 'id')->whereNull('deleted_at')],
            'model' => ['nullable', 'string', 'max:255'],
            // Silinmiş kaydın serisi de dolu sayılır (seri nesnenin kimliğidir).
            'serial_no' => ['nullable', 'string', 'max:255', Rule::unique('equipment', 'serial_no')->ignore($equipment?->id)],
            'notes' => ['nullable', 'string', 'max:2000'],
            // Modül alanları (`extensions.{modül}.*`; kurallar equipment.rules kancasıyla).
            'extensions' => ['nullable', 'array'],
            // Özel alanlar; kategoriye özel olanlar seçilen kategoriye göre.
            ...CustomFields::rules(CustomFieldRegistry::EQUIPMENT, $this->string('equipment_category_id')->toString() ?: null),
        ];

        /** @var array<string, mixed> $rules */
        $rules = hooks()->apply('equipment.rules', $rules, $this, $equipment);

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            ...CustomFields::attributes(CustomFieldRegistry::EQUIPMENT, $this->string('equipment_category_id')->toString() ?: null),
            'account_id' => 'müşteri',
            'equipment_category_id' => 'kategori',
            'equipment_brand_id' => 'marka',
            'model' => 'model',
            'serial_no' => 'seri numarası',
            'notes' => 'not',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'serial_no.unique' => 'Bu seri numarasıyla kayıtlı bir cihaz var.',
        ];
    }
}
