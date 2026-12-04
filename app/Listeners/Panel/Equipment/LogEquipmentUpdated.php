<?php

declare(strict_types=1);

namespace App\Listeners\Panel\Equipment;

use App\Concerns\LogsActivity;
use App\Events\Panel\Equipment\EquipmentUpdatedEvent;

class LogEquipmentUpdated
{
    use LogsActivity;

    public function handle(EquipmentUpdatedEvent $event): void
    {
        $userName = $event->causer->name;

        $this->logActivity(
            logName: 'equipment',
            causer: $event->causer,
            event: 'updated',
            message: "{$userName}, cihaz kaydını güncelledi.",
            subject: $event->equipment,
            properties: array_filter(['changes' => $event->changes]),
        );
    }
}
