<?php

declare(strict_types=1);

namespace App\Listeners\Panel\Members;

use App\Concerns\LogsActivity;
use App\Events\Panel\Members\MemberUpdatedEvent;

class LogMemberUpdated
{
    use LogsActivity;

    public function handle(MemberUpdatedEvent $event): void
    {
        $causerName = $event->causer->name;

        $this->logActivity(
            logName: 'panel.member',
            subject: $event->user,
            causer: $event->causer,
            event: 'updated',
            message: "{$causerName}, {$event->user->name} müşteri kaydını güncelledi.",
            properties: array_filter([
                'user_id' => $event->user->id,
                'fields' => $event->fields,
            ]),
        );
    }
}
