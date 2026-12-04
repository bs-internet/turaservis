<?php

declare(strict_types=1);

namespace App\Notifications\Panel\Members;

use App\Mail\Panel\Members\CustomerStatementMail;
use App\Models\Account;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Notification;

/** Müşterinin servis dökümü, PDF ekli (panelden elle gönderilir; yalnız e-posta). */
class CustomerStatementNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  list<string>  $recordIds
     */
    public function __construct(
        public readonly Account $account,
        public readonly array $recordIds,
        public readonly string $label,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): CustomerStatementMail
    {
        $email = $notifiable instanceof AnonymousNotifiable
            ? (string) $notifiable->routeNotificationFor('mail')
            : (string) $notifiable->email;

        return (new CustomerStatementMail($this->account, $this->recordIds, $this->label))->to($email);
    }
}
