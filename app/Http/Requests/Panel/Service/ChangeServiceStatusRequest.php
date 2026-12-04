<?php

declare(strict_types=1);

namespace App\Http\Requests\Panel\Service;

use App\Enums\ServiceStatusCode;
use App\Models\ServiceRecord;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangeServiceStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    // "İşleme al" ucu (panel.service.start) hedefi kendisi bilir.
    protected function prepareForValidation(): void
    {
        if ($this->routeIs('panel.service.start')) {
            $this->merge(['status' => ServiceStatusCode::InProgress->value]);
        }
    }

    /**
     * Geçişin kuralları (kapanmış kayıt, modül koşulları) ServiceTransitions'tadır;
     * burada biçim ve modüllerin geçiş alanları (`extensions.{modül}.*`,
     * ör. teslime hazır kontrol maddeleri) denetlenir.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = [
            'status' => ['required', 'string', Rule::exists('service_statuses', 'code')],
            'note' => ['nullable', 'string', 'max:1000'],
            'extensions' => ['nullable', 'array'],
        ];

        $record = $this->route('record');

        if (! $record instanceof ServiceRecord) {
            return $rules;
        }

        /** @var array<string, mixed> $rules */
        $rules = hooks()->apply('service.transition.rules', $rules, $record, (string) $this->input('status'));

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'status' => 'durum',
            'note' => 'not',
        ];
    }
}
