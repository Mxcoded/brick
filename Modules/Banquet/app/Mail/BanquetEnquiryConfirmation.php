<?php

namespace Modules\Banquet\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Modules\Banquet\Models\BanquetEnquiry;

class BanquetEnquiryConfirmation extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public BanquetEnquiry $enquiry) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from.address', 'no-reply@example.com'), config('mail.from.name', setting('hotel_name', 'Hotel'))),
            subject: 'We received your event enquiry '.$this->enquiry->reference,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'banquet::emails.enquiry-confirmation',
            with: ['enquiry' => $this->enquiry],
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
