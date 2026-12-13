<?php

declare(strict_types=1);

namespace App\Http\Requests\Panel\Service;

use App\Models\ServiceRecord;
use App\Rules\PhoneNumberRule;
use App\Support\CustomFields\CustomFieldRegistry;
use App\Support\CustomFields\CustomFields;
use App\Support\Service\Accessories;
use App\Support\Service\Cargo;
use Illuminate\Foundation\Http\FormRequest;

class UpdateServiceIntakeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Kaydın cihazının kategorisi (kategoriye özel alanlar için). */
    public function categoryId(): ?string
    {
        /** @var ServiceRecord|null $record */
        $record = $this->route('record');

        return $record?->equipment()->withTrashed()->value('equipment_category_id');
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('accessories')) {
            $this->merge(['accessories' => Accessories::normalize($this->input('accessories'))]);
        }

        if ($this->has('faults')) {
            $this->merge(['faults' => Accessories::normalize($this->input('faults'))]);
        }

        if ($this->has('damages')) {
            $this->merge(['damages' => Accessories::normalize($this->input('damages'))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // Tanımlı arıza seçildiyse müşterinin anlatımı boş kalabilir.
            'complaint' => ['required_without:faults', 'nullable', 'string', 'max:2000'],
            'faults' => ['nullable', 'array', 'max:20'],
            'faults.*' => ['string', 'max:150'],
            'accessories' => ['nullable', 'array', 'max:20'],
            'accessories.*' => ['string', 'max:100'],
            'intake_note' => ['nullable', 'string', 'max:2000'],
            'damages' => ['nullable', 'array', 'max:20'],
            'damages.*' => ['string', 'max:150'],
            'dropoff_name' => ['nullable', 'string', 'max:255'],
            'dropoff_phone' => ['nullable', 'string', 'max:32', new PhoneNumberRule],
            'dropoff_relation' => ['nullable', 'string', 'max:64'],
            ...Cargo::arrivalRules($this->route('record')?->arrival_carrier_id),
            ...CustomFields::rules(CustomFieldRegistry::SERVICE, $this->categoryId()),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'complaint.required_without' => 'Arızayı yazın ya da tanımlı arızalardan seçin.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'damages' => 'hasarlar',
            'dropoff_name' => 'getiren kişinin adı',
            'dropoff_phone' => 'getiren kişinin telefonu',
            'dropoff_relation' => 'yakınlığı',
            ...Cargo::attributes(),
            ...CustomFields::attributes(CustomFieldRegistry::SERVICE, $this->categoryId()),
            'complaint' => 'arıza / şikâyet',
            'faults' => 'tanımlı arızalar',
            'faults.*' => 'arıza',
            'accessories' => 'aksesuarlar',
            'accessories.*' => 'aksesuar',
            'intake_note' => 'kayıt notu',
        ];
    }
}
