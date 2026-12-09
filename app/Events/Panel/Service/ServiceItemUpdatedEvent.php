<?php

declare(strict_types=1);

namespace App\Events\Panel\Service;

use App\Models\ServiceItem;
use App\Models\ServiceRecord;
use App\Models\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ServiceItemUpdatedEvent
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly ServiceRecord $record,
        public readonly ServiceItem $item,
        public readonly User $causer,
        /** Doğrulanan form verisi; modül alanları `extensions` altında. */
        public readonly array $input = [],
        /** @var array<string, array{from: mixed, to: mixed}> Ne değişti (AttributeChanges::pending). */
        public readonly array $changes = [],
    ) {}
}
