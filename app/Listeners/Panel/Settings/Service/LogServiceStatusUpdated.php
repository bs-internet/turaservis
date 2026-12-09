<?php

declare(strict_types=1);

namespace App\Listeners\Panel\Settings\Service;

use App\Concerns\LogsActivity;
use App\Events\Panel\Settings\Service\ServiceStatusUpdatedEvent;

class LogServiceStatusUpdated
{
    use LogsActivity;

    public function handle(ServiceStatusUpdatedEvent $event): void
    {
        $userName = $event->causer->name;

        $this->logActivity(
            logName: 'definitions',
            causer: $event->causer,
            event: 'updated',
            message: "{$userName}, {$event->status->code} servis durumunun adını / rengini güncelledi.",
            subject: $event->status,
        );
    }
}
