<?php

declare(strict_types=1);

namespace App\Listeners\Panel\Tools\Definitions\Carrier;

use App\Concerns\LogsActivity;
use App\Events\Panel\Tools\Definitions\Carrier\CarrierDeactivatedEvent;

class LogCarrierDeactivated
{
    use LogsActivity;

    public function handle(CarrierDeactivatedEvent $event): void
    {
        $userName = $event->causer->name;
        $carrierName = $event->carrier->name;

        $this->logActivity(
            logName: 'carrier',
            subject: $event->carrier,
            causer: $event->causer,
            event: 'deactivated',
            message: "{$userName}, {$carrierName} kargo firmasını pasifleştirdi.",
        );
    }
}
