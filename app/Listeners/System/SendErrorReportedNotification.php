<?php

declare(strict_types=1);

namespace App\Listeners\System;

use App\Events\System\ErrorReportedEvent;
use App\Models\User;
use App\Notifications\System\ErrorReportedNotification;
use App\Support\Permissions\OwnerRole;
use Illuminate\Support\Facades\Notification;

/**
 * Raporlanan hata: `turaservis.error_alerts.to` adreslerine, adres yoksa
 * aktif işletme sahibine ve Super Admin'lere (e-posta + panel bildirimi).
 */
class SendErrorReportedNotification
{
    public function handle(ErrorReportedEvent $event): void
    {
        $notification = new ErrorReportedNotification($event);
        $addresses = array_values(array_filter(array_map('trim', explode(',', (string) config('turaservis.error_alerts.to', '')))));

        if ($addresses !== []) {
            Notification::route('mail', $addresses)->notify($notification);

            return;
        }

        $recipients = User::query()->admin()->active()->role([OwnerRole::NAME, 'Super Admin'])->get();

        if ($recipients->isNotEmpty()) {
            Notification::send($recipients, $notification);
        }
    }
}
