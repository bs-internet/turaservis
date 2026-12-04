<?php

declare(strict_types=1);

namespace App\Listeners\Panel\Service;

use App\Concerns\LogsActivity;
use App\Events\Panel\Service\ServiceDiagnosedEvent;

class LogServiceDiagnosed
{
    use LogsActivity;

    public function handle(ServiceDiagnosedEvent $event): void
    {
        $userName = $event->causer->name;
        $action = $event->diagnosis->revision > 1 ? 'arıza tespitini güncelledi' : 'arıza tespitini girdi';

        $this->logActivity(
            logName: 'service',
            causer: $event->causer,
            event: 'diagnosed',
            message: "{$userName}, {$event->record->number} numaralı serviste {$action}.",
            subject: $event->record,
        );
    }
}
