<?php

declare(strict_types=1);

namespace App\Listeners\Panel\Equipment\EquipmentCategory;

use App\Concerns\LogsActivity;
use App\Events\Panel\Equipment\EquipmentCategory\EquipmentCategoryCreatedEvent;

class LogEquipmentCategoryCreated
{
    use LogsActivity;

    public function handle(EquipmentCategoryCreatedEvent $event): void
    {
        $userName = $event->causer->name;

        $this->logActivity(
            logName: 'definitions',
            causer: $event->causer,
            event: 'created',
            message: "{$userName}, {$event->category->name} cihaz kategorisini oluşturdu.",
            subject: $event->category,
        );
    }
}
