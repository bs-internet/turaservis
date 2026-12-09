<?php

declare(strict_types=1);

namespace App\Events\Panel\Settings\Service;

use App\Models\CustomField;
use App\Models\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CustomFieldDeletedEvent
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly CustomField $field,
        public readonly User $causer,
    ) {}
}
