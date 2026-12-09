<?php

declare(strict_types=1);

namespace App\Events\Panel\Settings\Integrations;

use App\Models\Integration;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Entegrasyon ayarları kaydedildi ya da açıldı / kapatıldı.
 * `change`: settings | activated | deactivated.
 */
class IntegrationUpdatedEvent
{
    use Dispatchable, SerializesModels;

    public const SETTINGS = 'settings';

    public const ACTIVATED = 'activated';

    public const DEACTIVATED = 'deactivated';

    public function __construct(
        public readonly Integration $integration,
        public readonly string $change,
        public readonly User $causer,
    ) {}
}
