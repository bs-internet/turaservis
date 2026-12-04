<?php

declare(strict_types=1);

namespace App\Listeners\Panel\Service;

use App\Events\Panel\Service\ServiceRecordCreatedEvent;
use App\Notifications\Panel\Service\ServiceCustomerNotification;
use App\Support\Service\ServiceCustomerNotifier;

class SendServiceReceivedMail
{
    public function handle(ServiceRecordCreatedEvent $event): void
    {
        ServiceCustomerNotifier::send($event->record, ServiceCustomerNotification::RECEIVED);
    }
}
