<?php

declare(strict_types=1);

namespace App\Listeners\Panel\Settings\Service;

use App\Concerns\LogsActivity;
use App\Events\Panel\Settings\Service\PriceItemUpdatedEvent;

class LogPriceItemUpdated
{
    use LogsActivity;

    public function handle(PriceItemUpdatedEvent $event): void
    {
        $this->logActivity(
            logName: 'definitions',
            causer: $event->causer,
            event: 'updated',
            message: "{$event->causer->name}, fiyat listesindeki “{$event->priceItem->name}” kalemini güncelledi.",
            subject: $event->priceItem,
            properties: array_filter(['changes' => $event->changes]),
        );
    }
}
