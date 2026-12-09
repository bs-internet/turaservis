<?php

declare(strict_types=1);

namespace App\Listeners\Panel\Service;

use App\Concerns\LogsActivity;
use App\Events\Panel\Service\ServiceRecordCreatedEvent;

class LogServiceRecordCreated
{
    use LogsActivity;

    public function handle(ServiceRecordCreatedEvent $event): void
    {
        $userName = $event->causer->name;

        $this->logActivity(
            logName: 'service',
            causer: $event->causer,
            event: 'created',
            message: "{$userName}, {$event->record->number} numaralı servis kaydını açtı.",
            subject: $event->record,
        );
    }
}
