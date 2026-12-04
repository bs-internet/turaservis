<?php

declare(strict_types=1);

namespace App\Listeners\Panel\Settings\Integrations;

use App\Concerns\LogsActivity;
use App\Events\Panel\Settings\Integrations\IntegrationUpdatedEvent;

class LogIntegrationUpdated
{
    use LogsActivity;

    public function handle(IntegrationUpdatedEvent $event): void
    {
        $replace = ['causer_name' => $event->causer->name, 'name' => $event->integration->name];

        $message = match ($event->change) {
            IntegrationUpdatedEvent::ACTIVATED => __(':causer_name, :name entegrasyonunu açtı.', $replace),
            IntegrationUpdatedEvent::DEACTIVATED => __(':causer_name, :name entegrasyonunu kapattı.', $replace),
            default => __(':causer_name, :name entegrasyonunun ayarlarını güncelledi.', $replace),
        };

        // Ayar değerleri (şifre, anahtar) kayda yazılmaz.
        $this->logActivity(
            logName: 'panel.integration',
            causer: $event->causer,
            event: $event->change === IntegrationUpdatedEvent::SETTINGS ? 'updated' : $event->change,
            message: $message,
            subject: $event->integration,
            properties: ['integration' => $event->integration->key],
        );
    }
}
