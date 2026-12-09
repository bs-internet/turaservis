<?php

declare(strict_types=1);

namespace App\Listeners\Panel\Service;

use App\Concerns\LogsActivity;
use App\Events\Panel\Service\ServiceItemUpdatedEvent;

class LogServiceItemUpdated
{
    use LogsActivity;

    public function handle(ServiceItemUpdatedEvent $event): void
    {
        $userName = $event->causer->name;

        $this->logActivity(
            logName: 'service',
            causer: $event->causer,
            event: 'item_updated',
            message: "{$userName}, {$event->record->number} numaralı servisin bir kalemini güncelledi.",
            subject: $event->record,
            properties: array_filter(['changes' => $event->changes]),
        );
    }
}
