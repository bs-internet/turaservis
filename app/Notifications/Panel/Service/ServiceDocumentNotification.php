<?php

declare(strict_types=1);

namespace App\Notifications\Panel\Service;

use App\Mail\Panel\Service\ServiceDocumentMail;
use App\Models\ServiceRecord;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Notification;

/** Fişin PDF'i ekli e-posta (panelden elle gönderilir; yalnız e-posta). */
class ServiceDocumentNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly ServiceRecord $record,
        public readonly string $type,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): ServiceDocumentMail
    {
        $email = $notifiable instanceof AnonymousNotifiable
            ? (string) $notifiable->routeNotificationFor('mail')
            : (string) $notifiable->email;

        return (new ServiceDocumentMail($this->record, $this->type))->to($email);
    }
}
