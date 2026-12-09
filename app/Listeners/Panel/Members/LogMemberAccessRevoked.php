<?php

declare(strict_types=1);

namespace App\Listeners\Panel\Members;

use App\Concerns\LogsActivity;
use App\Events\Panel\Members\MemberAccessRevokedEvent;

class LogMemberAccessRevoked
{
    use LogsActivity;

    public function handle(MemberAccessRevokedEvent $event): void
    {
        $causerName = $event->causer->name;

        $this->logActivity(
            logName: 'panel.member',
            subject: $event->user,
            causer: $event->causer,
            event: 'access_revoked',
            message: "{$causerName}, {$event->user->name} müşterisinin üyeliğini kapattı.",
            properties: [
                'user_id' => $event->user->id,
            ],
        );
    }
}
