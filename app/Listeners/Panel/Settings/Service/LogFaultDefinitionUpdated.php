<?php

declare(strict_types=1);

namespace App\Listeners\Panel\Settings\Service;

use App\Concerns\LogsActivity;
use App\Events\Panel\Settings\Service\FaultDefinitionUpdatedEvent;

class LogFaultDefinitionUpdated
{
    use LogsActivity;

    public function handle(FaultDefinitionUpdatedEvent $event): void
    {
        $userName = $event->causer->name;

        $this->logActivity(
            logName: 'definitions',
            causer: $event->causer,
            event: 'updated',
            message: "{$userName}, “{$event->fault->name}” {$this->noun($event->fault->kind)} güncelledi.",
            subject: $event->fault,
            properties: array_filter(['changes' => $event->changes]),
        );
    }

    private function noun(string $kind): string
    {
        return match ($kind) {
            'damage' => 'tanımlı hasarını',
            'check' => 'teslim öncesi kontrol maddesini',
            default => 'tanımlı arızasını',
        };
    }
}
