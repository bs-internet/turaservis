<?php

declare(strict_types=1);

namespace App\Events\Panel\Settings\General;

use App\Models\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class SettingsUpdatedEvent
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly User $causer,
        /** @var list<string> Değişen ayar anahtarları. */
        public readonly array $fields = [],
    ) {}
}
