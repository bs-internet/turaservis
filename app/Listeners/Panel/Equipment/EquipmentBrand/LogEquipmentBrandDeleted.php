<?php

declare(strict_types=1);

namespace App\Listeners\Panel\Equipment\EquipmentBrand;

use App\Concerns\LogsActivity;
use App\Events\Panel\Equipment\EquipmentBrand\EquipmentBrandDeletedEvent;

class LogEquipmentBrandDeleted
{
    use LogsActivity;

    public function handle(EquipmentBrandDeletedEvent $event): void
    {
        $userName = $event->causer->name;

        $this->logActivity(
            logName: 'definitions',
            causer: $event->causer,
            event: 'deleted',
            message: "{$userName}, {$event->brand->name} markasını sildi.",
            subject: $event->brand,
        );
    }
}
