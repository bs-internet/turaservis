<?php

declare(strict_types=1);

namespace App\Listeners\Panel\Equipment\EquipmentCategory;

use App\Concerns\LogsActivity;
use App\Events\Panel\Equipment\EquipmentCategory\EquipmentCategoryDeletedEvent;

class LogEquipmentCategoryDeleted
{
    use LogsActivity;

    public function handle(EquipmentCategoryDeletedEvent $event): void
    {
        $userName = $event->causer->name;

        $this->logActivity(
            logName: 'definitions',
            causer: $event->causer,
            event: 'deleted',
            message: "{$userName}, {$event->category->name} cihaz kategorisini sildi.",
            subject: $event->category,
        );
    }
}
