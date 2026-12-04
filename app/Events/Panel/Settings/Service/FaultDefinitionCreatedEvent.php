<?php

declare(strict_types=1);

namespace App\Events\Panel\Settings\Service;

use App\Models\FaultDefinition;
use App\Models\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class FaultDefinitionCreatedEvent
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly FaultDefinition $fault,
        public readonly User $causer,
    ) {}
}
