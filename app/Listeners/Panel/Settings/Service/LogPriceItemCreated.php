<?php

declare(strict_types=1);

namespace App\Listeners\Panel\Settings\Service;

use App\Concerns\LogsActivity;
use App\Events\Panel\Settings\Service\PriceItemCreatedEvent;

class LogPriceItemCreated
{
    use LogsActivity;

    public function handle(PriceItemCreatedEvent $event): void
    {
        $this->logActivity(
            logName: 'definitions',
            causer: $event->causer,
            event: 'created',
            message: "{$event->causer->name}, fiyat listesine “{$event->priceItem->name}” kalemini ekledi.",
            subject: $event->priceItem,
        );
    }
}
