<?php

declare(strict_types=1);

namespace App\Listeners\Panel\Service;

use App\Concerns\LogsActivity;
use App\Events\Panel\Service\ServiceItemAddedEvent;

class LogServiceItemAdded
{
    use LogsActivity;

    public function handle(ServiceItemAddedEvent $event): void
    {
        $userName = $event->causer->name;

        $this->logActivity(
            logName: 'service',
            causer: $event->causer,
            event: 'item_added',
            message: "{$userName}, {$event->record->number} numaralı servise kalem ekledi.",
            subject: $event->record,
        );
    }
}
