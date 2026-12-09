<?php

declare(strict_types=1);

namespace App\Events\Panel\Settings\Service;

use App\Models\PriceItem;
use App\Models\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PriceItemCreatedEvent
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly PriceItem $priceItem,
        public readonly User $causer,
    ) {}
}
