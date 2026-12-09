<?php

declare(strict_types=1);

namespace App\Http\Requests\Panel\Equipment;

use App\Enums\Status;
use App\Models\EquipmentBrand;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveEquipmentBrandRequest extends FormRequest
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
        /** @var EquipmentBrand|null $brand */
        $brand = $this->route('brand');

        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('equipment_brands', 'name')->ignore($brand?->id)->whereNull('deleted_at')],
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
            'name' => 'marka adı',
            'status' => 'durum',
            'sort_order' => 'sıra',
        ];
    }
}
