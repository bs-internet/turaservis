<?php

declare(strict_types=1);

namespace App\Listeners\Panel\Service;

use App\Concerns\LogsActivity;
use App\Events\Panel\Service\ServiceCancelledEvent;

class LogServiceCancelled
{
    use LogsActivity;

    public function handle(ServiceCancelledEvent $event): void
    {
        $userName = $event->causer->name;

        $this->logActivity(
            logName: 'service',
            causer: $event->causer,
            event: 'cancelled',
            message: "{$userName}, {$event->record->number} numaralı servis kaydını iptal etti.",
            subject: $event->record,
        );
    }
}
