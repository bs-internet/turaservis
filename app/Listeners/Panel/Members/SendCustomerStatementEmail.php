<?php

declare(strict_types=1);

namespace App\Listeners\Panel\Members;

use App\Events\Panel\Members\CustomerStatementEmailRequestedEvent;
use App\Notifications\Panel\Members\CustomerStatementNotification;
use Illuminate\Support\Facades\Notification;

class SendCustomerStatementEmail
{
    public function handle(CustomerStatementEmailRequestedEvent $event): void
    {
        // Alıcı sistemde kayıtlı olmayabilir (ör. firmanın muhasebesi): anlık bildirim.
        Notification::route('mail', $event->email)
            ->notify(new CustomerStatementNotification($event->account, $event->recordIds, $event->label));
    }
}
