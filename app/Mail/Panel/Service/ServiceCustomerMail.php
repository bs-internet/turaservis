<?php

declare(strict_types=1);

namespace App\Mail\Panel\Service;

use App\Models\ServiceRecord;
use App\Models\User;
use App\Notifications\Panel\Service\ServiceCustomerNotification;
use App\Support\BusinessProfile;
use App\Support\Service\ServiceAppLink;
use App\Support\Service\ServiceDocument;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ServiceCustomerMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly User $user,
        public readonly ServiceRecord $record,
        public readonly string $kind,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: BusinessProfile::toArray()['name'].' — '.ServiceCustomerNotification::title($this->kind, $this->record->number, ServiceCustomerNotification::shipped($this->record, $this->kind)),
        );
    }

    public function content(): Content
    {
        // Müşteriye giden içerik fişle aynıdır (teslimde tutarlar dahil).
        $doc = ServiceDocument::make(
            $this->record->fresh() ?? $this->record,
            $this->kind === ServiceCustomerNotification::RECEIVED ? ServiceDocument::INTAKE : ServiceDocument::DELIVERY,
        );

        return new Content(
            markdown: 'mail.panel.service.customer',
            with: [
                'user' => $this->user,
                'kind' => $this->kind,
                'doc' => $doc,
                'summary' => ServiceCustomerNotification::summary($this->kind, ServiceCustomerNotification::shipped($this->record, $this->kind)),
                // Üyeliği açık müşteri üye alanına, diğeri takip sayfasına gider.
                'trackingUrl' => ServiceAppLink::url($this->record, $this->user),
                // Takip sayfası fişteki şifreyi ister; üye alanı oturumla açılır.
                'member' => $this->user->hasAppAccess(),
            ],
        );
    }
}
