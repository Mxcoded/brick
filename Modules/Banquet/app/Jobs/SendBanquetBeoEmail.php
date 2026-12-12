<?php

namespace Modules\Banquet\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Modules\Banquet\Mail\BanquetBeoMail;
use Modules\Banquet\Models\BanquetBeoRevision;
use Modules\Banquet\Models\BanquetBeoShare;
use Modules\Banquet\Services\BanquetBeoDocxService;
use Modules\Banquet\Services\BanquetBeoPdfService;

class SendBanquetBeoEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public array $backoff = [30, 120, 300];

    public function __construct(
        public BanquetBeoRevision $revision,
        public BanquetBeoShare $share,
    ) {}

    public function handle(BanquetBeoPdfService $pdf, BanquetBeoDocxService $docx): void
    {
        $revision = $this->revision->fresh();
        $share = $this->share->fresh();

        if (! $revision || ! $share) {
            return;
        }

        if (! $revision->pdf_path) {
            $revision->update(['pdf_path' => $pdf->generate($revision)]);
        }
        if (! $revision->docx_path) {
            $revision->update(['docx_path' => $docx->generate($revision)]);
        }

        Mail::to($share->email)->send(new BanquetBeoMail($revision->fresh(), $share));
    }

    public function failed(\Throwable $exception): void
    {
        Log::error('BEO email failed', [
            'revision_id' => $this->revision->id,
            'share_id' => $this->share->id,
            'email' => $this->share->email,
            'error' => $exception->getMessage(),
        ]);
    }
}
