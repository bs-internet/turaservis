<?php

declare(strict_types=1);

namespace App\Events\Panel\Service;

use App\Models\ServiceRecord;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** Kabul / teslim fişinin (PDF ekli) e-postayla gönderilmesi istendi. */
class ServiceDocumentEmailRequestedEvent
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly ServiceRecord $record,
        public readonly string $type,
        public readonly string $email,
        public readonly User $causer,
    ) {}
}
