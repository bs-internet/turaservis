<?php

declare(strict_types=1);

namespace App\Listeners\Panel\Service;

use App\Concerns\LogsActivity;
use App\Events\Panel\Service\PaymentRecordedEvent;
use App\Support\Money;

class LogPaymentRecorded
{
    use LogsActivity;

    public function handle(PaymentRecordedEvent $event): void
    {
        $userName = $event->causer->name;

        $this->logActivity(
            logName: 'service',
            causer: $event->causer,
            event: 'payment_recorded',
            message: "{$userName}, {$event->record->number} numaralı servis için ".Money::format($event->payment->amount).' tahsilat girdi.',
            subject: $event->record,
        );
    }
}
