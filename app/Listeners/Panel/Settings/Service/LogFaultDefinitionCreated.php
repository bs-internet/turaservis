<?php

declare(strict_types=1);

namespace App\Listeners\Panel\Settings\Service;

use App\Concerns\LogsActivity;
use App\Events\Panel\Settings\Service\FaultDefinitionCreatedEvent;

class LogFaultDefinitionCreated
{
    use LogsActivity;

    public function handle(FaultDefinitionCreatedEvent $event): void
    {
        $userName = $event->causer->name;

        $this->logActivity(
            logName: 'definitions',
            causer: $event->causer,
            event: 'created',
            message: "{$userName}, “{$event->fault->name}” {$this->noun($event->fault->kind)} ekledi.",
            subject: $event->fault,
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
