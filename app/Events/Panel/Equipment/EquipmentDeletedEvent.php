<?php

declare(strict_types=1);

namespace App\Events\Panel\Equipment;

use App\Models\Equipment;
use App\Models\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class EquipmentDeletedEvent
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly Equipment $equipment,
        public readonly User $causer,
    ) {}
}
