<?php

declare(strict_types=1);

namespace App\Listeners\Panel\Settings\Service;

use App\Concerns\LogsActivity;
use App\Events\Panel\Settings\Service\PriceItemDeletedEvent;

class LogPriceItemDeleted
{
    use LogsActivity;

    public function handle(PriceItemDeletedEvent $event): void
    {
        $this->logActivity(
            logName: 'definitions',
            causer: $event->causer,
            event: 'deleted',
            message: "{$event->causer->name}, fiyat listesinden “{$event->priceItem->name}” kalemini sildi.",
            subject: $event->priceItem,
        );
    }
}
