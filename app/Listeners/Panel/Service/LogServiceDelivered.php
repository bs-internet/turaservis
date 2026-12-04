<?php

declare(strict_types=1);

namespace App\Listeners\Panel\Service;

use App\Concerns\LogsActivity;
use App\Events\Panel\Service\ServiceDeliveredEvent;

class LogServiceDelivered
{
    use LogsActivity;

    public function handle(ServiceDeliveredEvent $event): void
    {
        $userName = $event->causer->name;

        $this->logActivity(
            logName: 'service',
            causer: $event->causer,
            event: 'delivered',
            message: "{$userName}, {$event->record->number} numaralı servisin cihazını teslim etti.",
            subject: $event->record,
        );
    }
}
