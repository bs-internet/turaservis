<?php

declare(strict_types=1);

namespace App\Events\Panel\Equipment\EquipmentCategory;

use App\Models\EquipmentCategory;
use App\Models\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class EquipmentCategoryCreatedEvent
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly EquipmentCategory $category,
        public readonly User $causer,
    ) {}
}
