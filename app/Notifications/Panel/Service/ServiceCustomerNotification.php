<?php

declare(strict_types=1);

namespace App\Notifications\Panel\Service;

use App\Mail\Panel\Service\ServiceCustomerMail;
use App\Models\ServiceRecord;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * Müşteriye servis bildirimi: kabul edildi / hazır / teslim edildi.
 *
 * E-posta her zaman (adres varsa); uygulama içi bildirim yalnız üyeliği
 * açık müşteriye (üye alanında görür).
 */
class ServiceCustomerNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public const RECEIVED = 'received';

    public const READY = 'ready';

    public const DELIVERED = 'delivered';

    public function __construct(
        public readonly ServiceRecord $record,
        public readonly string $kind,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        $channels = [];

        if ($notifiable instanceof User && filled($notifiable->email)) {
            $channels[] = 'mail';
        }

        if ($notifiable instanceof User && $notifiable->hasAppAccess()) {
            $channels[] = 'database';
        }

        return $channels;
    }

    public function toMail(object $notifiable): ServiceCustomerMail
    {
        /** @var User $notifiable */
        return (new ServiceCustomerMail($notifiable, $this->record, $this->kind))->to($notifiable->email);
    }

    /**
     * @return array<string, string>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'service.'.$this->kind,
            'title' => self::title($this->kind, $this->record->number, self::shipped($this->record, $this->kind)),
            'message' => self::summary($this->kind, self::shipped($this->record, $this->kind)),
        ];
    }

    /** Teslim kargoyla mı yapıldı (bildirim metni ona göre). */
    public static function shipped(ServiceRecord $record, string $kind): bool
    {
        return $kind === self::DELIVERED && ($record->delivery()->first()?->byCargo() ?? false);
    }

    public static function title(string $kind, string $number, bool $shipped = false): string
    {
        return match (true) {
            $shipped => "{$number}: cihazınız kargoya verildi",
            $kind === self::READY => "{$number}: cihazınız hazır",
            $kind === self::DELIVERED => "{$number}: cihazınız teslim edildi",
            default => "{$number}: cihazınız servise alındı",
        };
    }

    public static function summary(string $kind, bool $shipped = false): string
    {
        return match (true) {
            $shipped => 'Cihazınız kargoya verildi. Gönderinizi kargo takip bağlantısından izleyebilirsiniz.',
            $kind === self::READY => 'Cihazınızın işlemleri tamamlandı, teslim alabilirsiniz.',
            $kind === self::DELIVERED => 'Cihazınız teslim edildi. Bizi tercih ettiğiniz için teşekkür ederiz.',
            default => 'Cihazınız servis kaydıyla teslim alındı. Durumunu takip bağlantısından izleyebilirsiniz.',
        };
    }
}
