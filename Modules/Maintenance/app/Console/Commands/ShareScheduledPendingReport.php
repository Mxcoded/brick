<?php

namespace Modules\Maintenance\Console\Commands;

use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Modules\Maintenance\Models\MaintenanceReportSend;
use Modules\Maintenance\Services\MaintenancePendingReportService;

class ShareScheduledPendingReport extends Command
{
    protected $signature = 'maintenance:share-pending-jobs {--scheduled : Only send when the configured schedule is due}';

    protected $description = 'Email the Pending Jobs report (PDF + Excel) to configured recipients';

    public function handle(MaintenancePendingReportService $service): int
    {
        if ($this->option('scheduled') && ! $this->isDueNow()) {
            return self::SUCCESS;
        }

        $trigger = $this->option('scheduled') ? 'scheduled' : 'manual';
        $record = $service->sendReport([], null, $trigger);

        if ($record->status === 'sent') {
            $this->info('Pending Jobs report sent to '.count($record->recipients ?? []).' recipient(s).');

            return self::SUCCESS;
        }

        $this->error('Pending Jobs report failed: '.($record->error ?: 'unknown error'));
        Log::error('Scheduled/manual Pending Jobs report command failed', [
            'report_send_id' => $record->id,
            'error' => $record->error,
        ]);

        return self::FAILURE;
    }

    private function isDueNow(): bool
    {
        if (! setting_enabled('maintenance_report_schedule_enabled')) {
            return false;
        }

        $now = now()->timezone('Africa/Lagos');
        $day = strtolower(trim((string) setting('maintenance_report_schedule_day', 'monday')));
        if ($day === '') {
            $day = 'monday';
        }

        $time = trim((string) setting('maintenance_report_schedule_time', '08:00'));
        try {
            $time = Carbon::parse($time)->format('H:i');
        } catch (\Throwable) {
            $time = '08:00';
        }

        if (strtolower($now->format('l')) !== $day || $now->format('H:i') !== $time) {
            return false;
        }

        return ! MaintenanceReportSend::query()
            ->where('trigger', 'scheduled')
            ->whereDate('created_at', $now->toDateString())
            ->exists();
    }
}
