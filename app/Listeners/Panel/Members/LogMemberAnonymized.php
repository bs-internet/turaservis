<?php

declare(strict_types=1);

namespace App\Listeners\Panel\Members;

use App\Concerns\LogsActivity;
use App\Events\Panel\Members\MemberAnonymizedEvent;

class LogMemberAnonymized
{
    use LogsActivity;

    public function handle(MemberAnonymizedEvent $event): void
    {
        // Kayda müşterinin adı yazılmaz (silinen veri geri gelmesin).
        $this->logActivity(
            logName: 'panel.member',
            subject: $event->user,
            causer: $event->causer,
            event: 'anonymized',
            message: "{$event->causer->name}, {$event->account->code} kodlu müşterinin kişisel verilerini sildi (KVKK).",
            properties: ['account' => $event->account->code],
        );
    }
}
