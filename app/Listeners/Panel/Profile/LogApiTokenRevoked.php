<?php

declare(strict_types=1);

namespace App\Listeners\Panel\Profile;

use App\Concerns\LogsActivity;
use App\Events\Panel\Profile\ApiTokenRevokedEvent;

class LogApiTokenRevoked
{
    use LogsActivity;

    public function handle(ApiTokenRevokedEvent $event): void
    {
        $this->logActivity(
            logName: 'profile',
            subject: $event->user,
            causer: $event->user,
            event: 'api_token_revoked',
            message: "{$event->user->name}, \"{$event->tokenName}\" adlı API anahtarını sildi.",
            properties: ['token' => $event->tokenName],
        );
    }
}
