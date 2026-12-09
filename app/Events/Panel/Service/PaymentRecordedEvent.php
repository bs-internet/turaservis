<?php

declare(strict_types=1);

namespace App\Events\Panel\Service;

use App\Models\Payment;
use App\Models\ServiceRecord;
use App\Models\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PaymentRecordedEvent
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly ServiceRecord $record,
        public readonly Payment $payment,
        public readonly User $causer,
    ) {}
}
