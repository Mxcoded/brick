<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Modules\Frontdeskcrm\Models\IdentityDocument;

class PurgeIdentityDocuments extends Command
{
    protected $signature = 'identity:purge-documents
                            {--dry-run : List what would be deleted without deleting anything}';

    protected $description = 'Delete scanned identity document copies after the configured retention period.';

    public function handle(): int
    {
        $days = max(1, (int) setting('id_retention_days', 90));
        $cutoff = now('Africa/Lagos')->subDays($days)->endOfDay();
        $dryRun = (bool) $this->option('dry-run');

        $documents = IdentityDocument::with('registration')
            ->whereNull('deleted_at')
            ->whereHas('registration', function ($query) use ($cutoff) {
                $query->where(function ($inner) use ($cutoff) {
                    $inner->where(function ($completed) use ($cutoff) {
                        $completed->whereNotNull('actual_checkout_at')
                            ->where('actual_checkout_at', '<=', $cutoff);
                    })->orWhere(function ($planned) use ($cutoff) {
                        $planned->whereNull('actual_checkout_at')
                            ->whereNotNull('check_out')
                            ->where('check_out', '<=', $cutoff);
                    });
                });
            })
            ->get();

        $this->info(($dryRun ? '[DRY RUN] ' : '')."Identity documents eligible: {$documents->count()} (retention {$days} days, cutoff {$cutoff->format('d M Y H:i')} WAT)");

        $deleted = 0;
        $missing = 0;

        foreach ($documents as $document) {
            $label = sprintf(
                '#%d registration #%s %s (%s)',
                $document->id,
                $document->registration_id ?? '—',
                $document->original_name,
                $document->path,
            );

            if ($dryRun) {
                $this->line('Would delete '.$label);

                continue;
            }

            if (Storage::disk($document->disk)->exists($document->path)) {
                Storage::disk($document->disk)->delete($document->path);
                $deleted++;
            } else {
                $missing++;
            }

            $document->update([
                'deleted_at' => now('Africa/Lagos'),
                'deletion_reason' => "Retention policy: {$days} days after check-out",
            ]);

            $this->line('Deleted '.$label);
        }

        if (! $dryRun) {
            Log::info('Identity document retention purge completed', [
                'days' => $days,
                'cutoff' => $cutoff->toIso8601String(),
                'eligible' => $documents->count(),
                'files_deleted' => $deleted,
                'files_already_missing' => $missing,
            ]);
        }

        $this->info($dryRun ? 'Dry run complete. Nothing was deleted.' : "Purge complete. Files deleted: {$deleted}; already missing: {$missing}.");

        return self::SUCCESS;
    }
}
