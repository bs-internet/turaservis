<?php

declare(strict_types=1);

namespace App\Listeners\Panel\Service;

use App\Concerns\LogsActivity;
use App\Events\Panel\Service\PaymentRemovedEvent;
use App\Support\Money;

class LogPaymentRemoved
{
    use LogsActivity;

    public function handle(PaymentRemovedEvent $event): void
    {
        $userName = $event->causer->name;

        $this->logActivity(
            logName: 'service',
            causer: $event->causer,
            event: 'payment_removed',
            message: "{$userName}, {$event->record->number} numaralı servisin ".Money::format($event->amount).' tutarlı tahsilatını sildi.',
            subject: $event->record,
        );
    }
}
