<?php

declare(strict_types=1);

namespace App\Listeners\Panel\Equipment\Accessory;

use App\Concerns\LogsActivity;
use App\Events\Panel\Equipment\Accessory\AccessoryDeletedEvent;

class LogAccessoryDeleted
{
    use LogsActivity;

    public function handle(AccessoryDeletedEvent $event): void
    {
        $userName = $event->causer->name;

        $this->logActivity(
            logName: 'definitions',
            causer: $event->causer,
            event: 'deleted',
            message: "{$userName}, {$event->accessory->name} aksesuarını sildi.",
            subject: $event->accessory,
        );
    }
}
