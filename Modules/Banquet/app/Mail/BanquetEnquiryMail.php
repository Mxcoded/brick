<?php

namespace Modules\Banquet\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Modules\Banquet\Models\BanquetEnquiry;

class BanquetEnquiryMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public BanquetEnquiry $enquiry,
        public string $pdfPath,
        public string $docxPath,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from.address', 'no-reply@example.com'), config('mail.from.name', setting('hotel_name', 'Hotel'))),
            replyTo: [new Address($this->enquiry->email, $this->enquiry->name)],
            subject: 'New Event Enquiry ['.$this->enquiry->reference.']: '.$this->enquiry->event_type.': '.($this->enquiry->company ?: $this->enquiry->name),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'banquet::emails.enquiry-internal',
            with: ['enquiry' => $this->enquiry],
        );
    }

    public function attachments(): array
    {
        return [
            Attachment::fromStorageDisk('local', $this->pdfPath)
                ->as('event-enquiry-'.$this->enquiry->reference.'.pdf')
                ->withMime('application/pdf'),
            Attachment::fromStorageDisk('local', $this->docxPath)
                ->as('event-enquiry-'.$this->enquiry->reference.'.docx')
                ->withMime('application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
        ];
    }
}
