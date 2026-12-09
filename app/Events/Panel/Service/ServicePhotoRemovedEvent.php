<?php

declare(strict_types=1);

namespace App\Events\Panel\Service;

use App\Models\ServiceRecord;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ServicePhotoRemovedEvent
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly ServiceRecord $record,
        public readonly string $fileName,
        public readonly User $causer,
    ) {}
}
