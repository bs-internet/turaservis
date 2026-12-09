<?php

declare(strict_types=1);

namespace App\Http\Requests\Panel\Service;

use Illuminate\Foundation\Http\FormRequest;

/** Arıza tespiti: bulgu (zorunlu), yapılacak iş, iç teknik not. */
class DiagnoseServiceRequest extends FormRequest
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
            'finding' => ['required', 'string', 'max:5000'],
            'work' => ['nullable', 'string', 'max:5000'],
            'internal_note' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'finding' => 'bulgu',
            'work' => 'yapılacak iş',
            'internal_note' => 'iç not',
        ];
    }
}
