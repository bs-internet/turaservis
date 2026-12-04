<?php

declare(strict_types=1);

namespace App\Events\Panel\Service;

use App\Models\ServiceRecord;
use App\Models\ServiceStatusChange;
use App\Models\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ServiceStatusChangedEvent
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly ServiceRecord $record,
        public readonly ServiceStatusChange $change,
        public readonly User $causer,
        /** @var array<string, mixed> Doğrulanmış istek; modül alanları `extensions` içinde. */
        public readonly array $input = [],
    ) {}
}
