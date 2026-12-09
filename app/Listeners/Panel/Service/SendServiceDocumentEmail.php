<?php

declare(strict_types=1);

namespace App\Listeners\Panel\Service;

use App\Events\Panel\Service\ServiceDocumentEmailRequestedEvent;
use App\Notifications\Panel\Service\ServiceDocumentNotification;
use Illuminate\Support\Facades\Notification;

class SendServiceDocumentEmail
{
    public function handle(ServiceDocumentEmailRequestedEvent $event): void
    {
        // Alıcı sistemde kayıtlı olmayabilir: anlık (on-demand) bildirim.
        Notification::route('mail', $event->email)
            ->notify(new ServiceDocumentNotification($event->record, $event->type));
    }
}
