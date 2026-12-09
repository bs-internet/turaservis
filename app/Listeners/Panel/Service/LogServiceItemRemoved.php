<?php

declare(strict_types=1);

namespace App\Listeners\Panel\Service;

use App\Concerns\LogsActivity;
use App\Events\Panel\Service\ServiceItemRemovedEvent;

class LogServiceItemRemoved
{
    use LogsActivity;

    public function handle(ServiceItemRemovedEvent $event): void
    {
        $userName = $event->causer->name;

        $this->logActivity(
            logName: 'service',
            causer: $event->causer,
            event: 'item_removed',
            message: "{$userName}, {$event->record->number} numaralı servisten bir kalem sildi.",
            subject: $event->record,
        );
    }
}
