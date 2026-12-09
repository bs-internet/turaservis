<?php

declare(strict_types=1);

namespace App\Events\Panel\Members;

use App\Models\Account;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** Müşterinin servis dökümünün (PDF ekli) e-postayla gönderilmesi istendi. */
class CustomerStatementEmailRequestedEvent
{
    use Dispatchable, SerializesModels;

    /**
     * @param  list<string>  $recordIds  istek anındaki döküm (dondurulmuş)
     */
    public function __construct(
        public readonly Account $account,
        public readonly User $member,
        public readonly array $recordIds,
        public readonly string $label,
        public readonly string $email,
        public readonly User $causer,
    ) {}
}
