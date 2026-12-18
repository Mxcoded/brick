<?php

namespace Modules\Maintenance\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PendingJobsReportMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $pdfPath,
        public string $xlsxPath,
        public string $reportSubject,
        public array $meta,
        public array $report,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(
                config('mail.from.address', 'no-reply@example.com'),
                config('mail.from.name', setting('hotel_name', 'Hotel')),
            ),
            subject: $this->reportSubject,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'maintenance::emails.pending-jobs-report',
            with: [
                'meta' => $this->meta,
                'report' => $this->report,
                'subject' => $this->reportSubject,
            ],
        );
    }

    public function attachments(): array
    {
        $attachments = [];
        $base = basename($this->pdfPath, '.pdf');

        if ($this->pdfPath) {
            $attachments[] = Attachment::fromStorageDisk('local', $this->pdfPath)
                ->as($base.'.pdf')
                ->withMime('application/pdf');
        }

        if ($this->xlsxPath) {
            $attachments[] = Attachment::fromStorageDisk('local', $this->xlsxPath)
                ->as($base.'.xlsx')
                ->withMime('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        }

        return $attachments;
    }
}
