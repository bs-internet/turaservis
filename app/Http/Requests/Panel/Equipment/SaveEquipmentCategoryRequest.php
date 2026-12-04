<?php

declare(strict_types=1);

namespace App\Http\Requests\Panel\Equipment;

use App\Enums\Status;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveEquipmentCategoryRequest extends FormRequest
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
            // Yalnız iki seviye: üst kategori kendisi bir alt kategori olamaz.
            'parent_id' => ['nullable', 'uuid', Rule::exists('equipment_categories', 'id')->whereNull('parent_id')->whereNull('deleted_at')],
            'name' => ['required', 'string', 'max:255'],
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
            'parent_id' => 'üst kategori',
            'name' => 'kategori adı',
            'status' => 'durum',
            'sort_order' => 'sıra',
        ];
    }
}
