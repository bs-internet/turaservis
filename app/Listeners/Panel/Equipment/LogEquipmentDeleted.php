<?php

declare(strict_types=1);

namespace App\Listeners\Panel\Equipment;

use App\Concerns\LogsActivity;
use App\Events\Panel\Equipment\EquipmentDeletedEvent;

class LogEquipmentDeleted
{
    use LogsActivity;

    public function handle(EquipmentDeletedEvent $event): void
    {
        $userName = $event->causer->name;

        $this->logActivity(
            logName: 'equipment',
            causer: $event->causer,
            event: 'deleted',
            message: "{$userName}, cihaz kaydını sildi.",
            subject: $event->equipment,
        );
    }
}
