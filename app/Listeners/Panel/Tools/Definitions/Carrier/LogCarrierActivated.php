<?php

declare(strict_types=1);

namespace App\Listeners\Panel\Tools\Definitions\Carrier;

use App\Concerns\LogsActivity;
use App\Events\Panel\Tools\Definitions\Carrier\CarrierActivatedEvent;

class LogCarrierActivated
{
    use LogsActivity;

    public function handle(CarrierActivatedEvent $event): void
    {
        $userName = $event->causer->name;
        $carrierName = $event->carrier->name;

        $this->logActivity(
            logName: 'carrier',
            subject: $event->carrier,
            causer: $event->causer,
            event: 'activated',
            message: "{$userName}, {$carrierName} kargo firmasını aktifleştirdi.",
        );
    }
}
