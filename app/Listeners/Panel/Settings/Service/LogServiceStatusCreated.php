<?php

declare(strict_types=1);

namespace App\Listeners\Panel\Settings\Service;

use App\Concerns\LogsActivity;
use App\Events\Panel\Settings\Service\ServiceStatusCreatedEvent;

class LogServiceStatusCreated
{
    use LogsActivity;

    public function handle(ServiceStatusCreatedEvent $event): void
    {
        $userName = $event->causer->name;

        $this->logActivity(
            logName: 'definitions',
            causer: $event->causer,
            event: 'created',
            message: "{$userName}, “{$event->status->name}” servis durumunu ekledi.",
            subject: $event->status,
        );
    }
}
