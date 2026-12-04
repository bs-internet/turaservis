<?php

declare(strict_types=1);

namespace App\Listeners\Panel\Equipment;

use App\Concerns\LogsActivity;
use App\Events\Panel\Equipment\EquipmentCreatedEvent;

class LogEquipmentCreated
{
    use LogsActivity;

    public function handle(EquipmentCreatedEvent $event): void
    {
        $userName = $event->causer->name;

        $this->logActivity(
            logName: 'equipment',
            causer: $event->causer,
            event: 'created',
            message: "{$userName}, yeni cihaz kaydı oluşturdu.",
            subject: $event->equipment,
        );
    }
}
