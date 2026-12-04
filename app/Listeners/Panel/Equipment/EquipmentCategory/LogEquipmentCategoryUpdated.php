<?php

declare(strict_types=1);

namespace App\Listeners\Panel\Equipment\EquipmentCategory;

use App\Concerns\LogsActivity;
use App\Events\Panel\Equipment\EquipmentCategory\EquipmentCategoryUpdatedEvent;

class LogEquipmentCategoryUpdated
{
    use LogsActivity;

    public function handle(EquipmentCategoryUpdatedEvent $event): void
    {
        $userName = $event->causer->name;

        $this->logActivity(
            logName: 'definitions',
            causer: $event->causer,
            event: 'updated',
            message: "{$userName}, {$event->category->name} cihaz kategorisini güncelledi.",
            subject: $event->category,
            properties: array_filter(['changes' => $event->changes]),
        );
    }
}
