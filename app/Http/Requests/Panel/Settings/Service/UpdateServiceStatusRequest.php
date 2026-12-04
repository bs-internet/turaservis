<?php

declare(strict_types=1);

namespace App\Http\Requests\Panel\Settings\Service;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateServiceStatusRequest extends FormRequest
{
    /** Ekranın tanıdığı renkler (lib/status-tone.ts ile aynı liste). */
    public const COLORS = ['slate', 'sky', 'blue', 'violet', 'amber', 'orange', 'emerald', 'teal', 'rose'];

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
            'name' => ['required', 'string', 'max:64'],
            'color' => ['required', Rule::in(self::COLORS)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'durum adı',
            'color' => 'renk',
        ];
    }
}
