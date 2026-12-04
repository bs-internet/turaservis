<?php

declare(strict_types=1);

namespace App\Listeners\Panel\Settings\Service;

use App\Concerns\LogsActivity;
use App\Events\Panel\Settings\Service\CustomFieldCreatedEvent;

class LogCustomFieldCreated
{
    use LogsActivity;

    public function handle(CustomFieldCreatedEvent $event): void
    {
        $userName = $event->causer->name;

        $this->logActivity(
            logName: 'definitions',
            causer: $event->causer,
            event: 'created',
            message: "{$userName}, “{$event->field->label}” özel alanını ekledi.",
            subject: $event->field,
        );
    }
}
