<?php

declare(strict_types=1);

namespace App\Events\Panel\Members;

use App\Models\Account;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Müşterinin kişisel verileri silindi (KVKK). Kişisel veri tutan modüller bu
 * olayı dinleyip `account` kimliğine bağlı kendi verilerini siler.
 */
class MemberAnonymizedEvent
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly Account $account,
        public readonly User $user,
        public readonly User $causer,
    ) {}
}
