<?php

declare(strict_types=1);

namespace App\Listeners\Panel\Settings\Service;

use App\Concerns\LogsActivity;
use App\Events\Panel\Settings\Service\ServiceStatusDeletedEvent;

class LogServiceStatusDeleted
{
    use LogsActivity;

    public function handle(ServiceStatusDeletedEvent $event): void
    {
        $userName = $event->causer->name;

        $this->logActivity(
            logName: 'definitions',
            causer: $event->causer,
            event: 'deleted',
            message: "{$userName}, “{$event->status->name}” servis durumunu sildi.",
            subject: $event->status,
        );
    }
}
