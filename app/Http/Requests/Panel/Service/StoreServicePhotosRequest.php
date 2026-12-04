<?php

declare(strict_types=1);

namespace App\Http\Requests\Panel\Service;

use Illuminate\Foundation\Http\FormRequest;

class StoreServicePhotosRequest extends FormRequest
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
            'photos' => ['required', 'array', 'min:1', 'max:10'],
            'photos.*' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'photos.required' => 'Fotoğraf seçin.',
            'photos.max' => 'Tek seferde en çok 10 fotoğraf yüklenebilir.',
            'photos.*.image' => 'Yalnız fotoğraf (JPG, PNG, WEBP) yüklenebilir.',
            'photos.*.mimes' => 'Yalnız fotoğraf (JPG, PNG, WEBP) yüklenebilir.',
            'photos.*.max' => 'Bir fotoğraf en çok 8 MB olabilir.',
        ];
    }
}
