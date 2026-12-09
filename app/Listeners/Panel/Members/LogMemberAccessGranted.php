<?php

declare(strict_types=1);

namespace App\Listeners\Panel\Members;

use App\Concerns\LogsActivity;
use App\Events\Panel\Members\MemberAccessGrantedEvent;

class LogMemberAccessGranted
{
    use LogsActivity;

    public function handle(MemberAccessGrantedEvent $event): void
    {
        $causerName = $event->causer->name;

        $this->logActivity(
            logName: 'panel.member',
            subject: $event->user,
            causer: $event->causer,
            event: 'access_granted',
            message: "{$causerName}, {$event->user->name} müşterisine üyelik açtı.",
            properties: [
                'user_id' => $event->user->id,
            ],
        );
    }
}
