<?php

declare(strict_types=1);

namespace App\Http\Requests\Panel\Tools\Definitions;

use App\Enums\Status;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveCarrierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'tracking_url' => filled($this->input('tracking_url')) ? trim((string) $this->input('tracking_url')) : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            // Müşteriye gösterilen bağlantı: yalnız http(s); {code} takip numarasının yeri.
            'tracking_url' => ['nullable', 'string', 'max:500', 'regex:#^https?://[^\s<>"]+$#i'],
            'status' => [Rule::enum(Status::class)],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tracking_url.regex' => 'Takip bağlantısı http:// ya da https:// ile başlamalı (ör. https://firma.com/takip?no={code}).',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'firma adı',
            'tracking_url' => 'takip bağlantısı',
        ];
    }
}
