<?php

namespace Modules\Banquet\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Modules\Banquet\Models\BanquetBeoRevision;
use Modules\Banquet\Models\BanquetBeoShare;

class BanquetBeoAcknowledgedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public BanquetBeoRevision $revision,
        public BanquetBeoShare $share,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(
                config('mail.from.address', 'no-reply@example.com'),
                config('mail.from.name', setting('hotel_name', 'Hotel')),
            ),
            subject: 'BEO '.$this->revision->order->order_id.' Rev '.$this->revision->revision_no.' acknowledged - '.$this->share->department_name,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'banquet::emails.beo-acknowledged',
            with: [
                'revision' => $this->revision,
                'share' => $this->share,
            ],
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
