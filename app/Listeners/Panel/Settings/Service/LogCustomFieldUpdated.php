<?php

declare(strict_types=1);

namespace App\Listeners\Panel\Settings\Service;

use App\Concerns\LogsActivity;
use App\Events\Panel\Settings\Service\CustomFieldUpdatedEvent;

class LogCustomFieldUpdated
{
    use LogsActivity;

    public function handle(CustomFieldUpdatedEvent $event): void
    {
        $userName = $event->causer->name;

        $this->logActivity(
            logName: 'definitions',
            causer: $event->causer,
            event: 'updated',
            message: "{$userName}, “{$event->field->label}” özel alanını güncelledi.",
            subject: $event->field,
            properties: array_filter(['changes' => $event->changes]),
        );
    }
}
