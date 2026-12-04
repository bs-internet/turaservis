<?php

declare(strict_types=1);

namespace App\Mail\Panel\Service;

use App\Models\ServiceRecord;
use App\Support\BusinessProfile;
use App\Support\Service\ServiceAppLink;
use App\Support\Service\ServiceDocument;
use App\Support\Service\ServiceReceiptPdf;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Kabul / teslim fişi e-postası: fişin PDF'i ekte. */
class ServiceDocumentMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly ServiceRecord $record,
        public readonly string $type,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: BusinessProfile::toArray()['name'].' — '.$this->record->number.' '.$this->title(),
        );
    }

    public function content(): Content
    {
        $record = $this->record->fresh() ?? $this->record;
        $member = $record->customer?->member;

        return new Content(
            markdown: 'mail.panel.service.document',
            with: [
                'doc' => ServiceDocument::make($record, $this->type),
                'title' => $this->title(),
                // Üyeliği açık müşteri üye alanına, diğeri takip sayfasına gider.
                'trackingUrl' => ServiceAppLink::url($record, $member),
                'member' => $member?->hasAppAccess() ?? false,
            ],
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        $record = $this->record->fresh() ?? $this->record;

        return [
            Attachment::fromData(fn (): string => ServiceReceiptPdf::output($record, $this->type), ServiceReceiptPdf::filename($record, $this->type))
                ->withMime('application/pdf'),
        ];
    }

    private function title(): string
    {
        return $this->type === ServiceDocument::DELIVERY ? 'teslim fişi' : 'servis kayıt fişi';
    }
}
