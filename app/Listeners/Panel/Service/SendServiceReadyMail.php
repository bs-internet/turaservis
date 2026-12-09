<?php

declare(strict_types=1);

namespace App\Listeners\Panel\Service;

use App\Enums\ServiceStatusCode;
use App\Events\Panel\Service\ServiceStatusChangedEvent;
use App\Notifications\Panel\Service\ServiceCustomerNotification;
use App\Support\Service\ServiceCustomerNotifier;

class SendServiceReadyMail
{
    public function handle(ServiceStatusChangedEvent $event): void
    {
        // Yalnız "hazır" durumuna geçişte.
        if ($event->change->to_code !== ServiceStatusCode::Ready->value) {
            return;
        }

        ServiceCustomerNotifier::send($event->record, ServiceCustomerNotification::READY);
    }
}
