<?php

declare(strict_types=1);

namespace App\Listeners\Panel\Equipment\EquipmentBrand;

use App\Concerns\LogsActivity;
use App\Events\Panel\Equipment\EquipmentBrand\EquipmentBrandCreatedEvent;

class LogEquipmentBrandCreated
{
    use LogsActivity;

    public function handle(EquipmentBrandCreatedEvent $event): void
    {
        $userName = $event->causer->name;

        $this->logActivity(
            logName: 'definitions',
            causer: $event->causer,
            event: 'created',
            message: "{$userName}, {$event->brand->name} markasını oluşturdu.",
            subject: $event->brand,
        );
    }
}
