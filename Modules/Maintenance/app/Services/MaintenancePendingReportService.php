<?php

namespace Modules\Maintenance\Services;

use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Maintenance\Exports\PendingJobsExport;
use Modules\Maintenance\Mail\PendingJobsReportMail;
use Modules\Maintenance\Models\MaintenanceLocation;
use Modules\Maintenance\Models\MaintenanceLog;
use Modules\Maintenance\Models\MaintenanceReportSend;

class MaintenancePendingReportService
{
    public const GROUP_ORDER = ['critical', 'urgent', 'normal', 'unset'];

    public function normalizeFilters(array $input): array
    {
        $days = $input['include_completed_days'] ?? null;

        return [
            'branch' => $this->nullable($input['branch'] ?? null),
            'urgency' => $this->nullable($input['urgency'] ?? null),
            'status' => $this->nullable($input['status'] ?? null),
            'location_id' => is_numeric($input['location_id'] ?? null) ? (int) $input['location_id'] : null,
            'vendor' => $this->nullable($input['vendor'] ?? null),
            'from' => $this->nullable($input['from'] ?? null),
            'to' => $this->nullable($input['to'] ?? null),
            'include_completed_days' => is_numeric($days) ? max(0, (int) $days) : null,
            'overdue_only' => filter_var($input['overdue_only'] ?? false, FILTER_VALIDATE_BOOLEAN),
        ];
    }

    public function query(array $filters)
    {
        $filters = $this->normalizeFilters($filters);
        $query = MaintenanceLog::query()->with(['jobLocations.location', 'assignee', 'roomUnit']);

        if ($filters['branch']) {
            $query->where('branch', $filters['branch']);
        }

        if ($filters['urgency']) {
            if ($filters['urgency'] === 'unset') {
                $query->where(function ($q) {
                    $q->where('urgency_to_set', true)->orWhereNull('urgency');
                });
            } else {
                $query->where('urgency', $filters['urgency']);
            }
        }

        if ($filters['status']) {
            $query->where('status', $filters['status']);
        } else {
            if (($filters['include_completed_days'] ?? 0) > 0) {
                $cutoff = today()->subDays($filters['include_completed_days'])->toDateString();
                $query->where(function ($q) use ($cutoff) {
                    $q->whereNotIn('status', [MaintenanceLog::STATUS_COMPLETED, MaintenanceLog::STATUS_CANCELLED])
                        ->orWhere(function ($completed) use ($cutoff) {
                            $completed->where('status', MaintenanceLog::STATUS_COMPLETED)
                                ->where(function ($date) use ($cutoff) {
                                    $date->whereDate('completion_date', '>=', $cutoff)
                                        ->orWhere(function ($fallback) use ($cutoff) {
                                            $fallback->whereNull('completion_date')
                                                ->whereDate('updated_at', '>=', $cutoff);
                                        });
                                });
                        });
                });
            } else {
                $query->whereNotIn('status', [MaintenanceLog::STATUS_COMPLETED, MaintenanceLog::STATUS_CANCELLED]);
            }
        }

        if ($filters['location_id']) {
            $query->whereHas('jobLocations', function ($q) use ($filters) {
                $q->where('maintenance_location_id', $filters['location_id']);
            });
        }

        if ($filters['vendor']) {
            $query->where('vendor', $filters['vendor']);
        }

        if ($filters['from']) {
            $query->whereDate('complaint_datetime', '>=', $filters['from']);
        }

        if ($filters['to']) {
            $query->whereDate('complaint_datetime', '<=', $filters['to']);
        }

        if ($filters['overdue_only']) {
            $query->overdue();
        }

        return $query->orderByRaw("CASE urgency WHEN 'critical' THEN 1 WHEN 'urgent' THEN 2 WHEN 'normal' THEN 3 ELSE 4 END")
            ->orderByRaw("CASE WHEN urgency = 'urgent' THEN expected_completion_date END ASC")
            ->orderBy('expected_completion_date')
            ->orderBy('id');
    }

    public function report(array $filters): array
    {
        $filters = $this->normalizeFilters($filters);
        $logs = $this->query($filters)->get();
        $pending = $logs->filter(fn (MaintenanceLog $log) => $log->isPending());

        $costByUrgency = [];
        $estimatedCostByUrgency = [];
        foreach (array_merge(self::GROUP_ORDER) as $urgency) {
            $bucket = $pending->filter(fn (MaintenanceLog $log) => ($log->urgency ?: 'unset') === $urgency);
            $costByUrgency[$urgency] = round($bucket->sum(fn (MaintenanceLog $log) => $log->costImplication()['amount'] ?? 0), 2);
            $estimatedCostByUrgency[$urgency] = round($bucket->sum(fn (MaintenanceLog $log) => (float) ($log->estimated_cost ?? 0)), 2);
        }

        $groups = [];
        foreach (self::GROUP_ORDER as $urgency) {
            $groups[$urgency] = $logs
                ->filter(fn (MaintenanceLog $log) => ($log->urgency ?: 'unset') === $urgency)
                ->values();
        }

        $summary = [
            'total_rows' => $logs->count(),
            'total_pending' => $pending->count(),
            'urgency_counts' => [
                'critical' => $pending->where('urgency', MaintenanceLog::URGENCY_CRITICAL)->count(),
                'urgent' => $pending->where('urgency', MaintenanceLog::URGENCY_URGENT)->count(),
                'normal' => $pending->where('urgency', MaintenanceLog::URGENCY_NORMAL)->count(),
                'unset' => $pending->filter(fn (MaintenanceLog $log) => ! $log->urgency)->count(),
            ],
            'overdue_count' => $pending->filter(fn (MaintenanceLog $log) => $log->isOverdue())->count(),
            'awaiting_quotation_count' => $pending->where('status', MaintenanceLog::STATUS_AWAITING_QUOTATION)->count(),
            'awaiting_approval_count' => $pending->where('status', MaintenanceLog::STATUS_AWAITING_APPROVAL)->count(),
            'awaiting_total_count' => $pending->whereIn('status', [
                MaintenanceLog::STATUS_AWAITING_QUOTATION,
                MaintenanceLog::STATUS_AWAITING_APPROVAL,
            ])->count(),
            'cost_by_urgency' => $costByUrgency,
            'estimated_cost_by_urgency' => $estimatedCostByUrgency,
            'total_cost_implication' => round($pending->sum(fn (MaintenanceLog $log) => $log->costImplication()['amount'] ?? 0), 2),
            'to_prioritise_count' => $this->toPrioritise($filters['branch'])->count(),
        ];

        return [
            'filters' => $filters,
            'logs' => $logs,
            'groups' => $groups,
            'group_labels' => $this->groupLabels(),
            'summary' => $summary,
            'to_prioritise' => $this->toPrioritise($filters['branch']),
            'meta' => $this->meta($filters, auth()->user()),
            'filter_summary' => $this->filterSummary($filters),
            'filter_options' => $this->filterOptions(),
        ];
    }

    public function toPrioritise(?string $branch = null): Collection
    {
        return MaintenanceLog::query()
            ->with(['jobLocations.location', 'assignee'])
            ->toPrioritise()
            ->when($branch, fn ($q) => $q->where('branch', $branch))
            ->orderByRaw("CASE urgency WHEN 'normal' THEN 1 ELSE 2 END")
            ->orderBy('created_at')
            ->get();
    }

    public function filterOptions(): array
    {
        return [
            'branches' => MaintenanceLocation::branchOptions(),
            'statuses' => MaintenanceLog::STATUSES,
            'urgencies' => MaintenanceLog::URGENCIES,
            'locations' => MaintenanceLocation::query()->orderBy('branch')->orderBy('sort_order')->orderBy('name')->get(),
            'vendors' => MaintenanceLog::query()->whereNotNull('vendor')->where('vendor', '!=', '')->distinct()->orderBy('vendor')->pluck('vendor')->all(),
        ];
    }

    public function filterSummary(array $filters): string
    {
        $filters = $this->normalizeFilters($filters);
        $parts = [];

        if ($filters['branch']) {
            $parts[] = 'Branch: '.MaintenanceLocation::branchLabel($filters['branch']);
        }
        if ($filters['urgency']) {
            $parts[] = 'Urgency: '.($filters['urgency'] === 'unset' ? 'Urgency to be set' : (MaintenanceLog::URGENCIES[$filters['urgency']] ?? $filters['urgency']));
        }
        if ($filters['status']) {
            $parts[] = 'Status: '.(MaintenanceLog::STATUSES[$filters['status']] ?? $filters['status']);
        }
        if ($filters['location_id']) {
            $parts[] = 'Location: '.(MaintenanceLocation::find($filters['location_id'])?->name ?? '#'.$filters['location_id']);
        }
        if ($filters['vendor']) {
            $parts[] = 'Vendor: '.$filters['vendor'];
        }
        if ($filters['from'] || $filters['to']) {
            $parts[] = 'Reported: '.($filters['from'] ?: 'start').' to '.($filters['to'] ?: 'now');
        }
        if (($filters['include_completed_days'] ?? 0) > 0) {
            $parts[] = 'Include completed in last '.$filters['include_completed_days'].' days';
        }
        if ($filters['overdue_only']) {
            $parts[] = 'Overdue only';
        }

        return $parts ? implode(' · ', $parts) : 'Default pending view (in progress statuses only)';
    }

    public function meta(array $filters, ?User $user = null): array
    {
        $filters = $this->normalizeFilters($filters);
        $now = now()->timezone('Africa/Lagos');

        return [
            'hotel_name' => (string) setting('hotel_name', 'Hotel'),
            'branch' => $filters['branch'] ? MaintenanceLocation::branchLabel($filters['branch']) : 'All branches',
            'report_date' => $now->format('d M Y'),
            'report_time' => $now->format('H:i').' (Africa/Lagos)',
            'generated_by' => $user?->name ?? 'System / Scheduler',
            'filters_used' => $this->filterSummary($filters),
        ];
    }

    public function recipients(): array
    {
        $value = trim((string) setting('maintenance_report_recipients'));
        if ($value === '') {
            $value = implode(',', array_filter([
                trim((string) setting('maintenance_head_email')),
                trim((string) setting('maintenance_gm_email')),
            ]));
        }

        if ($value === '') {
            $value = implode(',', config('mail.maintenance_recipients', []));
        }

        $emails = preg_split('/[,;]+/', $value) ?: [];

        return array_values(array_unique(array_filter(
            array_map('trim', $emails),
            fn ($email) => filter_var($email, FILTER_VALIDATE_EMAIL)
        )));
    }

    public function sendReport(array $filters = [], ?User $user = null, string $trigger = 'manual'): MaintenanceReportSend
    {
        $filters = $this->normalizeFilters($filters);
        $report = $this->report($filters);
        $meta = $this->meta($filters, $user);
        $stamp = now()->timezone('Africa/Lagos')->format('Y-m-d-His');
        $pdfPath = "maintenance/reports/pending-jobs-report-{$stamp}.pdf";
        $xlsxPath = "maintenance/reports/pending-jobs-report-{$stamp}.xlsx";

        $pdf = Pdf::loadView('maintenance::reports.pending-jobs-pdf', [
            'report' => $report,
            'meta' => $meta,
            'summary' => $report['summary'],
            'filterSummary' => $report['filter_summary'],
        ])->setPaper('a4', 'landscape');

        $pdfBytes = $pdf->output();
        $xlsxBytes = Excel::raw(new PendingJobsExport($report, $meta), ExcelFormat::XLSX);

        Storage::disk('local')->put($pdfPath, $pdfBytes);
        Storage::disk('local')->put($xlsxPath, $xlsxBytes);

        $recipients = $this->recipients();
        $subject = 'Pending Jobs Report - '.$meta['branch'].' - '.$meta['report_date'];
        $record = MaintenanceReportSend::create([
            'generated_by' => $user?->id,
            'trigger' => $trigger,
            'filters' => $filters,
            'recipients' => $recipients,
            'subject' => $subject,
            'pdf_path' => $pdfPath,
            'xlsx_path' => $xlsxPath,
            'status' => 'pending',
        ]);

        if ($recipients === []) {
            $record->update([
                'status' => 'failed',
                'error' => 'No report recipients are configured.',
            ]);

            return $record->fresh();
        }

        try {
            Mail::to($recipients)->send(new PendingJobsReportMail(
                $pdfPath,
                $xlsxPath,
                $subject,
                $meta,
                $report
            ));
            $record->update([
                'status' => 'sent',
                'sent_at' => now(),
                'error' => null,
            ]);
        } catch (\Throwable $e) {
            $record->update([
                'status' => 'failed',
                'error' => mb_substr($e->getMessage(), 0, 2000),
            ]);
            Log::error('Pending Jobs report share failed', [
                'report_send_id' => $record->id,
                'error' => $e->getMessage(),
            ]);
        }

        return $record->fresh();
    }

    private function groupLabels(): array
    {
        return [
            'critical' => 'Critical — deal with immediately',
            'urgent' => 'Urgent — needs a timeline',
            'normal' => 'Normal — to be prioritised',
            'unset' => 'Urgency to be set',
        ];
    }

    private function nullable(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
