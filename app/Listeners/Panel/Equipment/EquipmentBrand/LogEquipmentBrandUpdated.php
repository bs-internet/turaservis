<?php

declare(strict_types=1);

namespace App\Listeners\Panel\Equipment\EquipmentBrand;

use App\Concerns\LogsActivity;
use App\Events\Panel\Equipment\EquipmentBrand\EquipmentBrandUpdatedEvent;

class LogEquipmentBrandUpdated
{
    use LogsActivity;

    public function handle(EquipmentBrandUpdatedEvent $event): void
    {
        $userName = $event->causer->name;

        $this->logActivity(
            logName: 'definitions',
            causer: $event->causer,
            event: 'updated',
            message: "{$userName}, {$event->brand->name} markasını güncelledi.",
            subject: $event->brand,
            properties: array_filter(['changes' => $event->changes]),
        );
    }
}
