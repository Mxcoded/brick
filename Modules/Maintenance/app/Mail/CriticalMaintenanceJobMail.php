<?php

namespace Modules\Maintenance\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Modules\Maintenance\Models\MaintenanceLog;

class CriticalMaintenanceJobMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public MaintenanceLog $log,
        public ?User $actor = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(
                config('mail.from.address', 'no-reply@example.com'),
                config('mail.from.name', setting('hotel_name', 'Hotel')),
            ),
            subject: 'CRITICAL maintenance job #'.$this->log->id.': '.str($this->log->nature_of_complaint)->limit(60),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'maintenance::emails.critical-job',
            with: [
                'log' => $this->log,
                'actor' => $this->actor,
            ],
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
