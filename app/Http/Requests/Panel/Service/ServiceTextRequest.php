<?php

declare(strict_types=1);

namespace App\Http\Requests\Panel\Service;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Tek metin alanlı servis işlemleri: not ekleme (`note`), iptal (`reason`).
 */
class ServiceTextRequest extends FormRequest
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
            'text' => ['required', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'text' => $this->routeIs('*.cancel') ? 'iptal nedeni' : 'not',
        ];
    }
}
