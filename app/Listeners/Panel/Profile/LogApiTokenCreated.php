<?php

declare(strict_types=1);

namespace App\Listeners\Panel\Profile;

use App\Concerns\LogsActivity;
use App\Events\Panel\Profile\ApiTokenCreatedEvent;
use App\Models\PersonalAccessToken;

class LogApiTokenCreated
{
    use LogsActivity;

    public function handle(ApiTokenCreatedEvent $event): void
    {
        $access = $event->token->can(PersonalAccessToken::WRITE) ? 'okuma ve yazma' : 'yalnız okuma';

        $this->logActivity(
            logName: 'profile',
            subject: $event->user,
            causer: $event->user,
            event: 'api_token_created',
            message: "{$event->user->name}, \"{$event->token->name}\" adlı API anahtarını oluşturdu ({$access}).",
            properties: [
                'token' => $event->token->name,
                'abilities' => $event->token->abilities,
                'expires_at' => $event->token->expires_at?->toIso8601String(),
            ],
        );
    }
}
