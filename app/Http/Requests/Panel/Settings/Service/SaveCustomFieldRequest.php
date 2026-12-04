<?php

declare(strict_types=1);

namespace App\Http\Requests\Panel\Settings\Service;

use App\Enums\Status;
use App\Models\CustomField;
use App\Support\CustomFields\CustomFieldRegistry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveCustomFieldRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        /** @var CustomField|null $field */
        $field = $this->route('field');
        $entity = app(CustomFieldRegistry::class)->get((string) ($field?->entity ?? $this->input('entity')));

        $options = $this->input('options');
        if (is_string($options)) {
            $options = preg_split('/\r\n|\r|\n/', $options) ?: [];
        }

        $this->merge([
            'label' => is_string($this->input('label')) ? trim(preg_replace('/\s+/u', ' ', $this->input('label')) ?? '') : $this->input('label'),
            'options' => $this->input('type') === 'select' && is_array($options)
                ? array_values(array_unique(array_filter(array_map(fn ($o) => is_string($o) ? trim($o) : '', $options), fn ($o) => $o !== '')))
                : null,
            // Kategori ve "müşteriye göster" yalnız destekleyen varlıkta.
            'equipment_category_id' => ($entity['by_category'] ?? false) && filled($this->input('equipment_category_id')) ? $this->input('equipment_category_id') : null,
            'show_to_customer' => ($entity['customer_visible'] ?? false) && $this->boolean('show_to_customer'),
            'required' => $this->boolean('required'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var CustomField|null $field */
        $field = $this->route('field');
        $entity = (string) ($field?->entity ?? $this->input('entity'));

        return [
            'entity' => [$field ? 'nullable' : 'required', Rule::in(array_keys(app(CustomFieldRegistry::class)->all()))],
            'label' => ['required', 'string', 'max:100', Rule::unique('custom_fields', 'label')
                ->where('entity', $entity)
                ->whereNull('deleted_at')
                ->ignore($field?->id)],
            'type' => ['required', Rule::in(array_keys(CustomField::TYPES))],
            'options' => ['nullable', 'required_if:type,select', 'array', 'max:50'],
            'options.*' => ['string', 'max:100'],
            'required' => ['boolean'],
            'equipment_category_id' => ['nullable', 'uuid', Rule::exists('equipment_categories', 'id')],
            'show_to_customer' => ['boolean'],
            'status' => ['required', Rule::enum(Status::class)],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'options.required_if' => 'Seçim listesine en az bir seçenek yazın (her satıra bir tane).',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'entity' => 'nereye',
            'label' => 'alan adı',
            'type' => 'tür',
            'options' => 'seçenekler',
            'equipment_category_id' => 'kategori',
            'status' => 'durum',
            'sort_order' => 'sıra',
        ];
    }
}
