<?php

declare(strict_types=1);

namespace App\Http\Requests\Panel\Members;

use App\Support\Customer\CustomerStatement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Müşterinin servis dökümü: hangi servisler (seçili, tümü, tarih aralığı,
 * ödenmiş, ödenmemiş) ve e-postayla gönderilecekse adres.
 */
class CustomerStatementRequest extends FormRequest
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
        $scope = $this->input('scope');

        return [
            'scope' => ['required', Rule::in(CustomerStatement::SCOPES)],
            'records' => [$scope === CustomerStatement::SELECTED ? 'required' : 'nullable', 'array', 'max:500'],
            'records.*' => ['uuid'],
            'from' => [$scope === CustomerStatement::RANGE ? 'required_without:to' : 'nullable', 'nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            // Yalnız e-postayla gönderirken.
            'email' => [$this->isMethod('post') ? 'required' : 'nullable', 'string', 'email:rfc', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'scope' => 'servisler',
            'records' => 'seçili servisler',
            'from' => 'başlangıç tarihi',
            'to' => 'bitiş tarihi',
            'email' => 'e-posta adresi',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'records.required' => 'Göndermek için listeden servis seçin.',
            'from.required_without' => 'Tarih aralığının başını ya da sonunu girin.',
        ];
    }

    /**
     * @return array{scope: string, records?: list<string>, from?: ?string, to?: ?string}
     */
    public function filters(): array
    {
        /** @var array{scope: string, records?: list<string>, from?: ?string, to?: ?string} $filters */
        $filters = $this->safe()->only(['scope', 'records', 'from', 'to']);

        return $filters;
    }
}
