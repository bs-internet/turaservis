<?php

declare(strict_types=1);

namespace App\Listeners\Panel\Settings\Service;

use App\Concerns\LogsActivity;
use App\Events\Panel\Settings\Service\CustomFieldDeletedEvent;

class LogCustomFieldDeleted
{
    use LogsActivity;

    public function handle(CustomFieldDeletedEvent $event): void
    {
        $userName = $event->causer->name;

        $this->logActivity(
            logName: 'definitions',
            causer: $event->causer,
            event: 'deleted',
            message: "{$userName}, “{$event->field->label}” özel alanını sildi.",
            subject: $event->field,
        );
    }
}
