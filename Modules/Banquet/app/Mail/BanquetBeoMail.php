<?php

namespace Modules\Banquet\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Modules\Banquet\Models\BanquetBeoRevision;
use Modules\Banquet\Models\BanquetBeoShare;

class BanquetBeoMail extends Mailable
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
            subject: 'BEO '.$this->revision->order->order_id.' Rev '.$this->revision->revision_no.' — '.$this->share->department_name,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'banquet::emails.beo-share',
            with: [
                'revision' => $this->revision,
                'share' => $this->share,
            ],
        );
    }

    public function attachments(): array
    {
        $attachments = [];

        if ($this->revision->pdf_path) {
            $attachments[] = Attachment::fromStorageDisk('local', $this->revision->pdf_path)
                ->as('BEO-'.$this->revision->order->order_id.'-rev-'.$this->revision->revision_no.'.pdf')
                ->withMime('application/pdf');
        }

        if ($this->revision->docx_path) {
            $attachments[] = Attachment::fromStorageDisk('local', $this->revision->docx_path)
                ->as('BEO-'.$this->revision->order->order_id.'-rev-'.$this->revision->revision_no.'.docx')
                ->withMime('application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        }

        return $attachments;
    }
}
