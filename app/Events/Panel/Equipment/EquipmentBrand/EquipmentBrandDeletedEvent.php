<?php

declare(strict_types=1);

namespace App\Events\Panel\Equipment\EquipmentBrand;

use App\Models\EquipmentBrand;
use App\Models\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class EquipmentBrandDeletedEvent
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly EquipmentBrand $brand,
        public readonly User $causer,
    ) {}
}
