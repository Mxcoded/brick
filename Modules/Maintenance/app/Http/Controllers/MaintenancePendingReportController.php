<?php

namespace Modules\Maintenance\Http\Controllers;

use App\Http\Controllers\Controller;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Maintenance\Exports\PendingJobsExport;
use Modules\Maintenance\Models\MaintenanceReportSend;
use Modules\Maintenance\Services\MaintenancePendingReportService;

class MaintenancePendingReportController extends Controller
{
    public function index(Request $request, MaintenancePendingReportService $service)
    {
        $report = $service->report($request->all());
        $recentSends = MaintenanceReportSend::with('generator')->latest()->take(10)->get();

        return view('maintenance::pending-jobs', [
            'report' => $report,
            'recentSends' => $recentSends,
        ]);
    }

    public function pdf(Request $request, MaintenancePendingReportService $service)
    {
        $report = $service->report($request->all());

        $pdf = Pdf::loadView('maintenance::reports.pending-jobs-pdf', [
            'report' => $report,
            'meta' => $report['meta'],
            'summary' => $report['summary'],
            'filterSummary' => $report['filter_summary'],
        ])->setPaper('a4', 'landscape');

        return $pdf->download('pending-jobs-report-'.now()->timezone('Africa/Lagos')->format('Y-m-d').'.pdf');
    }

    public function excel(Request $request, MaintenancePendingReportService $service)
    {
        $report = $service->report($request->all());

        return Excel::download(
            new PendingJobsExport($report, $report['meta']),
            'pending-jobs-report-'.now()->timezone('Africa/Lagos')->format('Y-m-d').'.xlsx'
        );
    }

    public function share(Request $request, MaintenancePendingReportService $service)
    {
        $record = $service->sendReport($request->all(), $request->user(), 'manual');

        if ($record->status === 'sent') {
            return back()->with('success', 'Pending Jobs report emailed to '.count($record->recipients ?? []).' recipient(s).');
        }

        return back()->with('error', 'Pending Jobs report could not be sent: '.($record->error ?: 'unknown error'));
    }
}
