<?php

declare(strict_types=1);

namespace App\Listeners\Panel\Service;

use App\Concerns\LogsActivity;
use App\Events\Panel\Service\ServiceDocumentEmailRequestedEvent;
use App\Support\Service\ServiceDocument;

class LogServiceDocumentEmailed
{
    use LogsActivity;

    public function handle(ServiceDocumentEmailRequestedEvent $event): void
    {
        $label = $event->type === ServiceDocument::DELIVERY ? 'teslim fişini' : 'kayıt fişini';

        $this->logActivity(
            logName: 'service',
            causer: $event->causer,
            event: 'document_emailed',
            message: "{$event->causer->name}, {$event->record->number} numaralı servisin {$label} {$event->email} adresine gönderdi.",
            subject: $event->record,
            properties: ['type' => $event->type, 'email' => $event->email],
        );
    }
}
