<?php

declare(strict_types=1);

namespace App\Events\Panel\Profile;

use App\Models\PersonalAccessToken;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ApiTokenCreatedEvent
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly User $user,
        public readonly PersonalAccessToken $token,
    ) {}
}
