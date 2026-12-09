<?php

declare(strict_types=1);

namespace App\Listeners\Panel\Service;

use App\Concerns\LogsActivity;
use App\Events\Panel\Service\ServicePhotosAddedEvent;

class LogServicePhotosAdded
{
    use LogsActivity;

    public function handle(ServicePhotosAddedEvent $event): void
    {
        $this->logActivity(
            logName: 'service',
            causer: $event->causer,
            event: 'photos_added',
            message: "{$event->causer->name}, {$event->record->number} numaralı servise {$event->count} fotoğraf ekledi.",
            subject: $event->record,
            properties: ['count' => $event->count],
        );
    }
}
