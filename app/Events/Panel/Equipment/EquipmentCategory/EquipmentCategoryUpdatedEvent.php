<?php

declare(strict_types=1);

namespace App\Events\Panel\Equipment\EquipmentCategory;

use App\Models\EquipmentCategory;
use App\Models\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class EquipmentCategoryUpdatedEvent
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly EquipmentCategory $category,
        public readonly User $causer,
        /** @var array<string, array{from: mixed, to: mixed}> Ne değişti (AttributeChanges::pending). */
        public readonly array $changes = [],
    ) {}
}
