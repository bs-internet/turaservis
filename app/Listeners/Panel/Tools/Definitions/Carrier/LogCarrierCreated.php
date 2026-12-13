<?php

declare(strict_types=1);

namespace App\Listeners\Panel\Tools\Definitions\Carrier;

use App\Concerns\LogsActivity;
use App\Events\Panel\Tools\Definitions\Carrier\CarrierCreatedEvent;

class LogCarrierCreated
{
    use LogsActivity;

    public function handle(CarrierCreatedEvent $event): void
    {
        $userName = $event->causer->name;
        $carrierName = $event->carrier->name;

        $this->logActivity(
            logName: 'carrier',
            subject: $event->carrier,
            causer: $event->causer,
            event: 'created',
            message: "{$userName}, {$carrierName} kargo firmasını oluşturdu.",
        );
    }
}
