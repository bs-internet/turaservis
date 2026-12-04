<?php

declare(strict_types=1);

namespace App\Listeners\Panel\Service;

use App\Events\Panel\Service\ServiceDeliveredEvent;
use App\Notifications\Panel\Service\ServiceCustomerNotification;
use App\Support\Service\ServiceCustomerNotifier;

class SendServiceDeliveredMail
{
    public function handle(ServiceDeliveredEvent $event): void
    {
        ServiceCustomerNotifier::send($event->record, ServiceCustomerNotification::DELIVERED);
    }
}
