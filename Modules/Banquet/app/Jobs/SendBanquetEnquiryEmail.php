<?php

namespace Modules\Banquet\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Modules\Banquet\Mail\BanquetEnquiryConfirmation;
use Modules\Banquet\Mail\BanquetEnquiryMail;
use Modules\Banquet\Models\BanquetEnquiry;
use Modules\Banquet\Services\BanquetEnquiryDocxService;
use Modules\Banquet\Services\BanquetEnquiryPdfService;

class SendBanquetEnquiryEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public array $backoff = [30, 120, 300];

    public function __construct(public BanquetEnquiry $enquiry) {}

    public function handle(BanquetEnquiryPdfService $pdfService, BanquetEnquiryDocxService $docxService): void
    {
        $enquiry = $this->enquiry->fresh();

        if (! $enquiry) {
            Log::warning('Banquet enquiry email skipped: record no longer exists', [
                'enquiry_id' => $this->enquiry->id,
            ]);

            return;
        }

        $pdfPath = $pdfService->generate($enquiry);
        $docxPath = $docxService->generate($enquiry);
        $enquiry->update([
            'pdf_path' => $pdfPath,
            'docx_path' => $docxPath,
            'documents_generated_at' => now(),
        ]);

        $recipient = trim((string) (
            setting('events_enquiry_recipient')
            ?: setting('enquiry_recipient_email')
            ?: setting('email')
            ?: config('mail.from.address')
        ));

        if ($recipient === '') {
            throw new \RuntimeException('No enquiry notification recipient is configured.');
        }

        $mail = Mail::to($recipient);

        if ($cc = $this->addresses(setting('events_enquiry_cc') ?: setting('enquiry_cc_emails'))) {
            $mail->cc($cc);
        }

        if ($bcc = $this->addresses(setting('events_enquiry_bcc') ?: setting('enquiry_bcc_emails'))) {
            $mail->bcc($bcc);
        }

        $mail->send(new BanquetEnquiryMail($enquiry, $pdfPath, $docxPath));

        Mail::to($enquiry->email)->send(new BanquetEnquiryConfirmation($enquiry));

        $enquiry->update([
            'email_status' => 'sent',
            'email_failed' => false,
            'email_error' => null,
            'email_sent_at' => now(),
        ]);
    }

    public function failed(\Throwable $exception): void
    {
        $enquiry = $this->enquiry->fresh();

        if (! $enquiry) {
            return;
        }

        $enquiry->update([
            'email_status' => 'failed',
            'email_failed' => true,
            'email_error' => mb_substr($exception->getMessage(), 0, 2000),
        ]);

        Log::error('Banquet enquiry email permanently failed', [
            'enquiry_id' => $enquiry->id,
            'reference' => $enquiry->reference,
            'error' => $exception->getMessage(),
        ]);
    }

    private function addresses(mixed $value): array
    {
        if (! is_string($value) || trim($value) === '') {
            return [];
        }

        return array_values(array_filter(array_map('trim', preg_split('/[,;]+/', $value) ?: [])));
    }
}
