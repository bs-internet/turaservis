<?php

declare(strict_types=1);

namespace App\Events\Panel\Service;

use App\Models\Delivery;
use App\Models\ServiceRecord;
use App\Models\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ServiceDeliveredEvent
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly ServiceRecord $record,
        public readonly Delivery $delivery,
        public readonly User $causer,
        /** Doğrulanan form verisi; modül alanları `extensions` altında. */
        public readonly array $input = [],
    ) {}
}
