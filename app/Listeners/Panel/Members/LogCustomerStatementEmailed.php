<?php

declare(strict_types=1);

namespace App\Listeners\Panel\Members;

use App\Concerns\LogsActivity;
use App\Events\Panel\Members\CustomerStatementEmailRequestedEvent;

class LogCustomerStatementEmailed
{
    use LogsActivity;

    public function handle(CustomerStatementEmailRequestedEvent $event): void
    {
        $count = count($event->recordIds);

        $this->logActivity(
            logName: 'panel.member',
            subject: $event->member,
            causer: $event->causer,
            event: 'statement_emailed',
            message: "{$event->causer->name}, {$event->member->name} müşterisinin servis dökümünü ({$event->label}, {$count} servis) {$event->email} adresine gönderdi.",
            properties: ['email' => $event->email, 'records' => $event->recordIds, 'label' => $event->label],
        );
    }
}
