<?php

declare(strict_types=1);

namespace App\Listeners\Panel\Equipment\Accessory;

use App\Concerns\LogsActivity;
use App\Events\Panel\Equipment\Accessory\AccessoryUpdatedEvent;

class LogAccessoryUpdated
{
    use LogsActivity;

    public function handle(AccessoryUpdatedEvent $event): void
    {
        $userName = $event->causer->name;

        $this->logActivity(
            logName: 'definitions',
            causer: $event->causer,
            event: 'updated',
            message: "{$userName}, {$event->accessory->name} aksesuarını güncelledi.",
            subject: $event->accessory,
            properties: array_filter(['changes' => $event->changes]),
        );
    }
}
