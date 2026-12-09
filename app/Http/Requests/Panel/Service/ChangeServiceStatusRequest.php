<?php

declare(strict_types=1);

namespace App\Http\Requests\Panel\Service;

use App\Enums\ServiceStatusCode;
use App\Models\ServiceRecord;
use App\Support\Service\DeliveryChecks;
use Closure;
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

        // Teslim öncesi kontrol: "Hazır"a geçerken kayda uyan maddelerin hepsi işaretlenir.
        if ($this->input('status') === ServiceStatusCode::Ready->value && ($checks = DeliveryChecks::for($record)) !== []) {
            $rules['checks'] = ['required', 'array', function (string $attribute, mixed $value, Closure $fail) use ($checks): void {
                if (is_array($value) && array_diff($checks, $value) !== []) {
                    $fail('Bütün kontrol maddelerini işaretleyin.');
                }
            }];
            $rules['checks.*'] = ['string', Rule::in($checks)];
            $rules['check_note'] = ['nullable', 'string', 'max:1000'];
        }

        /** @var array<string, mixed> $rules */
        $rules = hooks()->apply('service.transition.rules', $rules, $record, (string) $this->input('status'));

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'checks.required' => 'Bütün kontrol maddelerini işaretleyin.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'status' => 'durum',
            'note' => 'not',
            'checks' => 'kontrol maddeleri',
            'check_note' => 'kontrol notu',
        ];
    }
}
