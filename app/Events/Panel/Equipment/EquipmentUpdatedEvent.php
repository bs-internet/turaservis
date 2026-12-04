<?php

declare(strict_types=1);

namespace App\Events\Panel\Equipment;

use App\Models\Equipment;
use App\Models\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class EquipmentUpdatedEvent
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly Equipment $equipment,
        public readonly User $causer,
        /** @var array<string, mixed> Doğrulanmış istek; modül alanları `extensions` içinde. */
        public readonly array $input = [],
        /** @var array<string, array{from: mixed, to: mixed}> Ne değişti (AttributeChanges::pending). */
        public readonly array $changes = [],
    ) {}
}
