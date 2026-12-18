<?php

namespace Modules\Maintenance\Http\Controllers;

use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Modules\Maintenance\Mail\MaintenanceNotification;
use Modules\Maintenance\Models\MaintenanceLocation;
use Modules\Maintenance\Models\MaintenanceLog;
use Modules\Maintenance\Models\MaintenanceLogAttachment;
use Modules\Maintenance\Models\MaintenanceReading;
use Modules\Maintenance\Services\MaintenanceJobService;
use Modules\Website\Models\RoomUnit;

class MaintenanceController extends Controller
{
    public function dashboard()
    {
        $totalLogs = MaintenanceLog::count();
        $openLogs = MaintenanceLog::open()->count();
        $completedLogs = MaintenanceLog::completed()->count();
        $cancelledLogs = MaintenanceLog::cancelled()->count();
        $thisMonth = MaintenanceLog::whereMonth('created_at', now()->month)->whereYear('created_at', now()->year)->count();

        $pendingCritical = MaintenanceLog::pending()->where('urgency', MaintenanceLog::URGENCY_CRITICAL)->count();
        $pendingUrgent = MaintenanceLog::pending()->where('urgency', MaintenanceLog::URGENCY_URGENT)->count();
        $pendingNormal = MaintenanceLog::pending()->where('urgency', MaintenanceLog::URGENCY_NORMAL)->count();
        $pendingUnset = MaintenanceLog::pending()->where(function ($q) {
            $q->where('urgency_to_set', true)->orWhereNull('urgency');
        })->count();
        $pendingOverdue = MaintenanceLog::overdue()->count();

        $departmentStats = MaintenanceLog::selectRaw('department, count(*) as count')
            ->groupBy('department')
            ->orderByDesc('count')
            ->get();

        $statusStats = MaintenanceLog::selectRaw('status, count(*) as count')
            ->groupBy('status')
            ->orderByDesc('count')
            ->get();

        $recentLogs = MaintenanceLog::with(['assignee', 'jobLocations.location'])->latest()->take(10)->get();

        $avgCompletionDays = MaintenanceLog::whereNotNull('completion_date')
            ->selectRaw('AVG(DATEDIFF(completion_date, DATE(complaint_datetime))) as avg_days')
            ->value('avg_days');

        // Daily Readings
        $todayReadings = MaintenanceReading::onDate(today())->get()->groupBy(fn ($r) => $r->reading_type.'.'.$r->category);
        $todayGen = MaintenanceReading::onDate(today())->byType('generator')->get();
        $todayDiesel = MaintenanceReading::onDate(today())->byType('diesel_reservoir')->first();
        $todayWater = MaintenanceReading::onDate(today())->byType('water_tank')->first();
        $todayColdRoom = MaintenanceReading::onDate(today())->byType('cold_room')->get();
        $recentReadings = MaintenanceReading::with('recorder')->latest('reading_date')->take(5)->get();

        $readingsThisWeek = MaintenanceReading::where('reading_date', '>=', now()->subDays(7))->count();
        $lastReadingDate = MaintenanceReading::max('reading_date');

        return view('maintenance::dashboard', compact(
            'totalLogs', 'openLogs', 'completedLogs', 'cancelledLogs', 'thisMonth',
            'pendingCritical', 'pendingUrgent', 'pendingNormal', 'pendingUnset', 'pendingOverdue',
            'departmentStats', 'statusStats', 'recentLogs', 'avgCompletionDays',
            'todayGen', 'todayDiesel', 'todayWater', 'todayColdRoom',
            'recentReadings', 'readingsThisWeek', 'lastReadingDate'
        ));
    }

    public function report(Request $request)
    {
        $logs = $this->filteredLogsQuery($request)
            ->latest('complaint_datetime')
            ->paginate(25)
            ->withQueryString();

        $summary = [
            'total' => $logs->total(),
            'open' => $this->filteredLogsQuery($request)->pending()->count(),
            'completed' => $this->filteredLogsQuery($request)->completed()->count(),
            'totalCost' => $this->filteredLogsQuery($request)->whereNotNull('cost_of_fixing')->sum('cost_of_fixing'),
        ];

        return view('maintenance::report', compact('logs', 'summary'));
    }

    public function exportReport(Request $request)
    {
        $logs = $this->filteredLogsQuery($request)->latest('complaint_datetime')->get();

        $pdf = Pdf::loadView('maintenance::reports.pdf', compact('logs'));

        return $pdf->download('maintenance-report-'.now()->format('Y-m-d').'.pdf');
    }

    private function filteredLogsQuery(Request $request)
    {
        $query = MaintenanceLog::query();

        if ($request->filled('department')) {
            $query->byDepartment($request->department);
        }

        if ($request->filled('status')) {
            $query->byStatus($request->status);
        }

        if ($request->filled('from')) {
            $query->where('complaint_datetime', '>=', $request->from);
        }

        if ($request->filled('to')) {
            $query->where('complaint_datetime', '<=', $request->to.' 23:59:59');
        }

        return $query;
    }

    public function index()
    {
        $logs = MaintenanceLog::with(['assignee', 'jobLocations.location'])->latest('created_at')->get();
        $departments = MaintenanceLog::DEPARTMENTS;

        return view('maintenance::index', compact('logs', 'departments'));
    }

    public function create()
    {
        return view('maintenance::create', [
            'locations' => MaintenanceLocation::active()->orderBy('branch')->orderBy('sort_order')->orderBy('name')->get(),
            'users' => User::active()->orderBy('name')->get(),
            'roomUnits' => RoomUnit::query()->orderBy('room_number')->get(),
            'statuses' => MaintenanceLog::STATUSES,
            'urgencies' => MaintenanceLog::URGENCIES,
            'urgencyDefinitions' => MaintenanceLog::urgencyDefinitions(),
            'branches' => MaintenanceLocation::branchOptions(),
        ]);
    }

    public function store(Request $request, MaintenanceJobService $service)
    {
        $validated = $this->validateJob($request);

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('maintenance', 'public');
        }

        $validated['affects_room_availability'] = $request->boolean('affects_room_availability');
        $validated['received_by'] = $validated['received_by'] ?? $request->user()->name;

        $log = $service->create($validated, $request->user());
        $this->storeUploadedAttachments($request, $log, $service, true);

        if ($log->urgency !== MaintenanceLog::URGENCY_CRITICAL) {
            $this->sendNotification($log, 'new');
        }

        return redirect()->route('maintenance.show', $log->id)
            ->with('success', 'Maintenance job created successfully.');
    }

    public function show(MaintenanceLog $maintenanceLog)
    {
        $maintenanceLog->load([
            'assignee',
            'roomUnit',
            'jobLocations.location',
            'notes.user',
            'attachments.uploader',
            'events.user',
        ]);

        return view('maintenance::show', compact('maintenanceLog'));
    }

    public function edit(MaintenanceLog $maintenanceLog)
    {
        $maintenanceLog->load(['jobLocations.location', 'attachments.uploader']);

        return view('maintenance::edit', [
            'maintenanceLog' => $maintenanceLog,
            'locations' => MaintenanceLocation::active()->orderBy('branch')->orderBy('sort_order')->orderBy('name')->get(),
            'users' => User::active()->orderBy('name')->get(),
            'roomUnits' => RoomUnit::query()->orderBy('room_number')->get(),
            'statuses' => MaintenanceLog::STATUSES,
            'urgencies' => MaintenanceLog::URGENCIES,
            'urgencyDefinitions' => MaintenanceLog::urgencyDefinitions(),
            'branches' => MaintenanceLocation::branchOptions(),
        ]);
    }

    public function update(Request $request, MaintenanceLog $maintenanceLog, MaintenanceJobService $service)
    {
        $validated = $this->validateJob($request, $maintenanceLog);

        if ($validated['urgency'] !== $maintenanceLog->urgency && ! $request->user()->can('maintenance.urgency.set')) {
            abort(403, 'You do not have permission to change urgency.');
        }

        if ($request->hasFile('image')) {
            if ($maintenanceLog->image) {
                Storage::disk('public')->delete($maintenanceLog->image);
            }
            $validated['image'] = $request->file('image')->store('maintenance', 'public');
        }

        if ($request->boolean('remove_image')) {
            if ($maintenanceLog->image) {
                Storage::disk('public')->delete($maintenanceLog->image);
            }
            $validated['image'] = null;
        }

        $validated['affects_room_availability'] = $request->boolean('affects_room_availability');
        $previousStatus = $maintenanceLog->status;

        $updated = $service->update($maintenanceLog, $validated, $request->user());
        $this->storeUploadedAttachments($request, $updated, $service, false);

        if ($updated->status !== $previousStatus) {
            $this->sendNotification($updated, 'status_update', $previousStatus);
        }

        return redirect()->route('maintenance.show', $updated->id)
            ->with('success', 'Maintenance job updated successfully.');
    }

    public function toggleStatus(Request $request, MaintenanceLog $maintenanceLog, MaintenanceJobService $service)
    {
        $request->validate(['status' => 'required|in:'.implode(',', array_keys(MaintenanceLog::STATUSES))]);

        $previousStatus = $maintenanceLog->status;

        try {
            $updated = $service->changeStatus($maintenanceLog, $request->status, $request->user());
        } catch (ValidationException $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => collect($e->errors())->flatten()->first(),
                ], 422);
            }

            throw $e;
        }

        if ($previousStatus !== $updated->status) {
            $this->sendNotification($updated, 'status_update', $previousStatus);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'status' => $updated->status,
                'label' => $updated->statusLabel(),
            ]);
        }

        return back()->with('success', 'Status updated to '.$updated->statusLabel().'.');
    }

    public function addNote(Request $request, MaintenanceLog $maintenanceLog, MaintenanceJobService $service)
    {
        $validated = $request->validate(['body' => 'required|string|max:5000']);
        $service->addNote($maintenanceLog, $validated['body'], $request->user());

        return back()->with('success', 'Progress note added.');
    }

    public function storeAttachment(Request $request, MaintenanceLog $maintenanceLog, MaintenanceJobService $service)
    {
        $validated = $request->validate([
            'type' => 'required|in:before,after,document,quotation',
            'file' => 'required|file|mimes:jpg,jpeg,png,webp,pdf,doc,docx,xls,xlsx|max:20480',
        ]);

        $service->storeAttachment($maintenanceLog, $request->file('file'), $validated['type'], $request->user());

        return back()->with('success', 'Attachment uploaded.');
    }

    public function deleteAttachment(MaintenanceLogAttachment $attachment, MaintenanceJobService $service)
    {
        $service->deleteAttachment($attachment);

        return back()->with('success', 'Attachment removed.');
    }

    public function destroy(MaintenanceLog $maintenanceLog)
    {
        $maintenanceLog->loadMissing('attachments');

        foreach ($maintenanceLog->attachments as $attachment) {
            if ($attachment->path) {
                Storage::disk('local')->delete($attachment->path);
            }
        }

        if ($maintenanceLog->image) {
            Storage::disk('public')->delete($maintenanceLog->image);
        }

        $maintenanceLog->delete();

        return redirect()->route('maintenance.index')->with('success', 'Log deleted successfully.');
    }

    public function quickStore(Request $request)
    {
        $validated = $request->validate([
            'location' => 'required|string|max:100',
            'department' => 'required|string|in:'.implode(',', array_keys(MaintenanceLog::DEPARTMENTS)),
            'priority' => 'required|in:'.implode(',', array_keys(MaintenanceLog::PRIORITIES)),
            'nature_of_complaint' => 'required|string',
            'lodged_by' => 'required|string|max:100',
            'received_by' => 'nullable|string|max:100',
            'complaint_datetime' => 'required|date',
            'image' => 'nullable|image|max:5120',
        ]);

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('maintenance', 'public');
        }

        $validated['received_by'] = $validated['received_by'] ?? auth()->user()->name;
        $validated['status'] = MaintenanceLog::STATUS_NEW;
        $validated['branch'] = 'primary';
        $validated['urgency'] = MaintenanceLog::URGENCY_NORMAL;
        $validated['urgency_to_set'] = false;
        $log = MaintenanceLog::create($validated);
        $this->sendNotification($log, 'new');

        return redirect()->back()->with('success', 'Issue reported successfully. Thank you!');
    }

    public function publicCreate()
    {
        return view('maintenance::public-create');
    }

    public function publicStore(Request $request)
    {
        $validated = $request->validate([
            'location' => 'required|string|max:100',
            'department' => 'required|string|in:'.implode(',', array_keys(MaintenanceLog::DEPARTMENTS)),
            'priority' => 'required|in:'.implode(',', array_keys(MaintenanceLog::PRIORITIES)),
            'nature_of_complaint' => 'required|string',
            'lodged_by' => 'required|string|max:100',
            'image' => 'nullable|image|max:5120',
        ]);

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('maintenance', 'public');
        }

        $validated['priority'] = $validated['priority'] ?? 'medium';
        $validated['complaint_datetime'] = now();
        $validated['status'] = MaintenanceLog::STATUS_NEW;
        $validated['branch'] = 'primary';
        $validated['urgency'] = MaintenanceLog::URGENCY_NORMAL;
        $validated['urgency_to_set'] = false;
        $log = MaintenanceLog::create($validated);
        $this->sendNotification($log, 'new');

        return redirect()->route('maintenance.public.create')
            ->with('success', 'Your issue has been reported. Thank you!');
    }

    public function qrCode()
    {
        $url = route('maintenance.public.create');

        return view('maintenance::qr', compact('url'));
    }

    private function validateJob(Request $request, ?MaintenanceLog $log = null): array
    {
        $statusKeys = implode(',', array_keys(MaintenanceLog::STATUSES));
        $urgencyKeys = implode(',', array_keys(MaintenanceLog::URGENCIES));
        $branchKeys = implode(',', array_keys(MaintenanceLocation::branchOptions()));

        $rules = [
            'branch' => 'required|string|in:'.$branchKeys,
            'department' => 'required|string|in:'.implode(',', array_keys(MaintenanceLog::DEPARTMENTS)),
            'location_ids' => 'required|array|min:1',
            'location_ids.*' => 'exists:maintenance_locations,id',
            'location_statuses' => 'nullable|array',
            'location_statuses.*' => 'nullable|in:'.$statusKeys,
            'location_notes' => 'nullable|array',
            'location_notes.*' => 'nullable|string|max:2000',
            'location_completed_dates' => 'nullable|array',
            'location_completed_dates.*' => 'nullable|date',
            'urgency' => 'required|in:'.$urgencyKeys,
            'assigned_to' => 'nullable|exists:users,id',
            'expected_completion_date' => 'nullable|date',
            'complaint_datetime' => 'required|date',
            'nature_of_complaint' => 'required|string',
            'image' => 'nullable|image|max:5120',
            'lodged_by' => 'required|string|max:100',
            'received_by' => 'nullable|string|max:100',
            'cost_of_fixing' => 'nullable|numeric|min:0',
            'completion_date' => 'nullable|date',
            'status' => 'required|in:'.$statusKeys,
            'vendor' => 'nullable|string|max:255',
            'quotation_reference' => 'nullable|string|max:255',
            'estimated_cost' => 'nullable|numeric|min:0',
            'quoted_cost' => 'nullable|numeric|min:0',
            'approved_cost' => 'nullable|numeric|min:0',
            'actual_cost' => 'nullable|numeric|min:0',
            'affects_room_availability' => 'nullable|boolean',
            'room_unit_id' => 'nullable|integer|exists:room_units,id',
            'urgency_reason' => 'nullable|string|max:1000',
            'prioritisation_reason' => 'nullable|string|max:1000',
            'status_reason' => 'nullable|string|max:1000',
            'attachments_before' => 'nullable|array',
            'attachments_before.*' => 'file|image|max:10240',
            'attachments_after' => 'nullable|array',
            'attachments_after.*' => 'file|image|max:10240',
            'attachments_documents' => 'nullable|array',
            'attachments_documents.*' => 'file|mimes:jpg,jpeg,png,webp,pdf,doc,docx,xls,xlsx|max:20480',
            'attachments_quotation' => 'nullable|array',
            'attachments_quotation.*' => 'file|mimes:jpg,jpeg,png,webp,pdf,doc,docx,xls,xlsx|max:20480',
        ];

        $validated = $request->validate($rules);

        unset(
            $validated['attachments_before'],
            $validated['attachments_after'],
            $validated['attachments_documents'],
            $validated['attachments_quotation']
        );

        if (array_key_exists('room_unit_id', $validated) && ! $validated['room_unit_id']) {
            $validated['room_unit_id'] = null;
        }

        if (array_key_exists('assigned_to', $validated) && ! $validated['assigned_to']) {
            $validated['assigned_to'] = null;
        }

        return $validated;
    }

    private function storeUploadedAttachments(Request $request, MaintenanceLog $log, MaintenanceJobService $service, bool $creating): void
    {
        $maps = [
            'attachments_before' => 'before',
            'attachments_after' => 'after',
            'attachments_documents' => 'document',
            'attachments_quotation' => 'quotation',
        ];

        foreach ($maps as $field => $type) {
            foreach ((array) $request->file($field, []) as $file) {
                if ($file) {
                    $service->storeAttachment($log, $file, $type, $request->user());
                }
            }
        }
    }

    protected function notificationRecipients(): array
    {
        return array_filter(array_map('trim', config('mail.maintenance_recipients', [])), fn ($email) => filter_var($email, FILTER_VALIDATE_EMAIL));
    }

    protected function sendNotification(MaintenanceLog $log, string $type, ?string $previousStatus = null): void
    {
        $recipients = $this->notificationRecipients();

        if (empty($recipients)) {
            Log::warning('No valid maintenance notification recipients configured', ['log_id' => $log->id, 'type' => $type]);

            return;
        }

        try {
            Mail::to($recipients)->queue(
                new MaintenanceNotification($log, $type, $previousStatus)
            );
            Log::info('Maintenance notification queued', [
                'log_id' => $log->id,
                'type' => $type,
                'recipients' => $recipients,
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to send maintenance notification', [
                'log_id' => $log->id,
                'type' => $type,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
