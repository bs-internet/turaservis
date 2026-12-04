<?php

declare(strict_types=1);

namespace App\Http\Requests\Panel\Service;

use App\Support\Service\ServiceDocument;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SendServiceDocumentRequest extends FormRequest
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
            'type' => ['required', Rule::in([ServiceDocument::INTAKE, ServiceDocument::DELIVERY])],
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'type' => 'belge',
            'email' => 'e-posta adresi',
        ];
    }
}
