<?php

declare(strict_types=1);

namespace App\Listeners\Panel\Service;

use App\Concerns\LogsActivity;
use App\Events\Panel\Service\ServiceRecordUpdatedEvent;

class LogServiceRecordUpdated
{
    use LogsActivity;

    public function handle(ServiceRecordUpdatedEvent $event): void
    {
        $userName = $event->causer->name;

        $this->logActivity(
            logName: 'service',
            causer: $event->causer,
            event: 'updated',
            message: "{$userName}, {$event->record->number} numaralı servis kaydının kayıt bilgilerini güncelledi.",
            subject: $event->record,
            properties: array_filter(['changes' => $event->changes]),
        );
    }
}
