<?php

declare(strict_types=1);

namespace App\Listeners\Panel\Service;

use App\Concerns\LogsActivity;
use App\Events\Panel\Service\ServicePhotoRemovedEvent;

class LogServicePhotoRemoved
{
    use LogsActivity;

    public function handle(ServicePhotoRemovedEvent $event): void
    {
        $this->logActivity(
            logName: 'service',
            causer: $event->causer,
            event: 'photo_removed',
            message: "{$event->causer->name}, {$event->record->number} numaralı servisten bir fotoğraf sildi.",
            subject: $event->record,
            properties: ['file' => $event->fileName],
        );
    }
}
