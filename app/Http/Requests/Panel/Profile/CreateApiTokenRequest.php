<?php

declare(strict_types=1);

namespace App\Http\Requests\Panel\Profile;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateApiTokenRequest extends FormRequest
{
    public const ACCESS = ['read', 'write'];

    /** Geçerlilik süresi (gün); `never`: süresiz. */
    public const EXPIRES = ['30', '90', '365', 'never'];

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
            'name' => ['required', 'string', 'max:100'],
            'access' => ['required', Rule::in(self::ACCESS)],
            'expires' => ['required', Rule::in(self::EXPIRES)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'anahtar adı',
            'access' => 'yetki',
            'expires' => 'geçerlilik süresi',
        ];
    }
}
