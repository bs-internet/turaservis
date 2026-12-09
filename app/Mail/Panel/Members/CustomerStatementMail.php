<?php

declare(strict_types=1);

namespace App\Mail\Panel\Members;

use App\Models\Account;
use App\Support\BusinessProfile;
use App\Support\Customer\CustomerStatement;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Müşterinin servis dökümü e-postası: dökümün PDF'i ekte. */
class CustomerStatementMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    /**
     * @param  list<string>  $recordIds
     */
    public function __construct(
        public readonly Account $account,
        public readonly array $recordIds,
        public readonly string $label,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: BusinessProfile::toArray()['name'].' — Servis dökümü',
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.panel.members.statement',
            with: [
                'doc' => CustomerStatement::document($this->account, $this->recordIds, $this->label),
            ],
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [
            Attachment::fromData(
                fn (): string => CustomerStatement::pdf($this->account, $this->recordIds, $this->label),
                CustomerStatement::filename($this->account),
            )->withMime('application/pdf'),
        ];
    }
}
