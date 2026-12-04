<?php

declare(strict_types=1);

namespace App\Http\Requests\Panel\Settings\Service;

use App\Enums\Status;
use App\Models\FaultDefinition;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveFaultDefinitionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('name'))) {
            $this->merge(['name' => trim(preg_replace('/\s+/u', ' ', $this->input('name')) ?? '')]);
        }

        if ($this->input('equipment_category_id') === '') {
            $this->merge(['equipment_category_id' => null]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var FaultDefinition|null $definition */
        $definition = $this->route('definition');
        $kind = $this->route('kind') === FaultDefinition::DAMAGE ? FaultDefinition::DAMAGE : FaultDefinition::FAULT;

        return [
            // Aynı ad aynı türde ve kategoride bir kez.
            'name' => ['required', 'string', 'max:150', Rule::unique('fault_definitions', 'name')
                ->ignore($definition?->id)
                ->where('kind', $kind)
                ->whereNull('deleted_at')
                ->where(fn ($query) => $this->input('equipment_category_id') === null
                    ? $query->whereNull('equipment_category_id')
                    : $query->where('equipment_category_id', $this->input('equipment_category_id')))],
            'equipment_category_id' => ['nullable', 'uuid', Rule::exists('equipment_categories', 'id')],
            'status' => ['required', Rule::enum(Status::class)],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'ad',
            'equipment_category_id' => 'kategori',
            'status' => 'durum',
            'sort_order' => 'sıra',
        ];
    }
}
