<?php

declare(strict_types=1);

namespace App\Http\Requests\Panel\Settings\General;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Müşteri bildirimleri: her bildirim türü açık ("1") ya da kapalı ("0").
 */
class UpdateNotificationSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'notify_service_received' => ['required', 'in:0,1'],
            'notify_service_ready' => ['required', 'in:0,1'],
            'notify_service_delivered' => ['required', 'in:0,1'],
        ];
    }
}
