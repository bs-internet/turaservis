<?php

declare(strict_types=1);

namespace App\Events\Panel\Tools\Definitions\Carrier;

use App\Models\Carrier;
use App\Models\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CarrierForceDeletedEvent
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly Carrier $carrier,
        public readonly User $causer,
    ) {}
}
