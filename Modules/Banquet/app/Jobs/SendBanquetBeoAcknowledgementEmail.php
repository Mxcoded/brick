<?php

namespace Modules\Banquet\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Modules\Banquet\Mail\BanquetBeoAcknowledgedMail;
use Modules\Banquet\Models\BanquetBeoShare;

class SendBanquetBeoAcknowledgementEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public array $backoff = [30, 120, 300];

    public function __construct(public BanquetBeoShare $share) {}

    public function handle(): void
    {
        $share = $this->share->fresh(['revision.order', 'revision.shares']);

        if (! $share || ! $share->revision || ! $share->isAcknowledged()) {
            return;
        }

        $recipients = $this->recipients();

        if ($recipients === []) {
            Log::warning('BEO acknowledgement notification skipped: no manager recipient configured', [
                'share_id' => $share->id,
                'revision_id' => $share->banquet_beo_revision_id,
            ]);

            return;
        }

        Mail::to($recipients)->send(new BanquetBeoAcknowledgedMail($share->revision, $share));
    }

    public function failed(\Throwable $exception): void
    {
        Log::error('BEO acknowledgement notification failed', [
            'share_id' => $this->share->id,
            'revision_id' => $this->share->banquet_beo_revision_id,
            'error' => $exception->getMessage(),
        ]);
    }

    private function recipients(): array
    {
        $value = setting('banquet_manager_email')
            ?: setting('events_enquiry_recipient')
            ?: setting('enquiry_recipient_email')
            ?: setting('email');

        if (! is_string($value) || trim($value) === '') {
            return [];
        }

        return array_values(array_unique(array_filter(array_map('trim', preg_split('/[,;]+/', $value) ?: []))));
    }
}
