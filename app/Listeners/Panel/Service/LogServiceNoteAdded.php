<?php

declare(strict_types=1);

namespace App\Listeners\Panel\Service;

use App\Concerns\LogsActivity;
use App\Events\Panel\Service\ServiceNoteAddedEvent;

class LogServiceNoteAdded
{
    use LogsActivity;

    public function handle(ServiceNoteAddedEvent $event): void
    {
        $userName = $event->causer->name;

        $this->logActivity(
            logName: 'service',
            causer: $event->causer,
            event: 'note_added',
            message: "{$userName}, {$event->record->number} numaralı servise not ekledi.",
            subject: $event->record,
        );
    }
}
