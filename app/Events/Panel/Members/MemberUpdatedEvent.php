<?php

declare(strict_types=1);

namespace App\Events\Panel\Members;

use App\Models\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MemberUpdatedEvent
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly User $user,
        public readonly User $causer,
        /** @var array<string, mixed> Doğrulanmış istek; modül alanları `extensions` içinde. */
        public readonly array $input = [],
        /** @var list<string> Değişen alanlar; kişisel veri olduğu için değer yazılmaz (AttributeChanges::fields). */
        public readonly array $fields = [],
    ) {}
}
