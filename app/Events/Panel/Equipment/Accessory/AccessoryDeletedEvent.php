<?php

declare(strict_types=1);

namespace App\Events\Panel\Equipment\Accessory;

use App\Models\Accessory;
use App\Models\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AccessoryDeletedEvent
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly Accessory $accessory,
        public readonly User $causer,
    ) {}
}
