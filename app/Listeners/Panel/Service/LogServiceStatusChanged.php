<?php

declare(strict_types=1);

namespace App\Listeners\Panel\Service;

use App\Concerns\LogsActivity;
use App\Events\Panel\Service\ServiceStatusChangedEvent;

class LogServiceStatusChanged
{
    use LogsActivity;

    public function handle(ServiceStatusChangedEvent $event): void
    {
        $userName = $event->causer->name;

        $this->logActivity(
            logName: 'service',
            causer: $event->causer,
            event: 'status_changed',
            message: "{$userName}, {$event->record->number} numaralı servisin durumunu \"{$event->change->from_name}\" → \"{$event->change->to_name}\" yaptı.",
            subject: $event->record,
            // "Hazır"a geçerken işaretlenen teslim öncesi kontrol maddeleri.
            properties: array_filter(['checks' => $event->input['checks'] ?? null]),
        );
    }
}
