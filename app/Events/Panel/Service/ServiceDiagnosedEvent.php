<?php

declare(strict_types=1);

namespace App\Events\Panel\Service;

use App\Models\ServiceDiagnosis;
use App\Models\ServiceRecord;
use App\Models\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** Arıza tespiti girildi ya da güncellendi (yeni sürüm). */
class ServiceDiagnosedEvent
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly ServiceRecord $record,
        public readonly ServiceDiagnosis $diagnosis,
        public readonly User $causer,
    ) {}
}
