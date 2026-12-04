<?php

declare(strict_types=1);

namespace App\Events\Panel\Service;

use App\Models\ServiceRecord;
use App\Models\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * `$input`: kabul isteğinin doğrulanmış verisi. Kabul formuna alan ekleyen
 * modüller kendi alanlarını buradan okuyup kendi tablolarına yazar.
 */
class ServiceRecordCreatedEvent
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * @param  array<string, mixed>  $input
     */
    public function __construct(
        public readonly ServiceRecord $record,
        public readonly User $causer,
        public readonly array $input = [],
    ) {}
}
