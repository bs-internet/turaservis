<?php

declare(strict_types=1);

namespace App\Http\Requests\Panel\Equipment;

use App\Enums\Status;
use App\Models\Accessory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveAccessoryRequest extends FormRequest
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
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Accessory|null $accessory */
        $accessory = $this->route('accessory');

        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('accessories', 'name')->ignore($accessory?->id)->whereNull('deleted_at')],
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
            'name' => 'aksesuar adı',
            'status' => 'durum',
            'sort_order' => 'sıra',
        ];
    }
}
