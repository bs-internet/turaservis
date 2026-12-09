<?php

declare(strict_types=1);

namespace App\Listeners\Panel\Equipment;

use App\Concerns\LogsActivity;
use App\Events\Panel\Equipment\EquipmentTransferredEvent;

/**
 * Devir günlüğü: kişisel veri yazılmaz (müşteri adı yok); hesap kimlikleri
 * özelliklerde durur.
 */
class LogEquipmentTransferred
{
    use LogsActivity;

    public function handle(EquipmentTransferredEvent $event): void
    {
        $userName = $event->causer->name;

        $this->logActivity(
            logName: 'equipment',
            causer: $event->causer,
            event: 'transferred',
            message: "{$userName}, {$event->equipment->label()} cihazını başka müşteriye devretti.",
            subject: $event->equipment,
            properties: ['from_account_id' => $event->from?->id, 'to_account_id' => $event->to->id],
        );
    }
}
