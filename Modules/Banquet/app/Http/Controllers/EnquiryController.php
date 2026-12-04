<?php

namespace Modules\Banquet\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Modules\Banquet\Jobs\SendBanquetEnquiryEmail;
use Modules\Banquet\Models\BanquetEnquiry;
use Modules\Banquet\Services\BanquetEnquiryDocxService;
use Modules\Banquet\Services\BanquetEnquiryPdfService;
use Modules\Banquet\Models\BanquetOrder;
use Modules\Banquet\Models\Customer;
use Yajra\DataTables\DataTables;

class EnquiryController extends Controller
{
    public function index()
    {
        $stats = [
            'total' => BanquetEnquiry::count(),
            'pending' => BanquetEnquiry::whereIn('status', ['new', 'Pending'])->count(),
            'contacted' => BanquetEnquiry::whereIn('status', ['contacted', 'Contacted'])->count(),
            'converted' => BanquetEnquiry::whereIn('status', ['confirmed', 'Converted'])->count(),
            'new_this_month' => BanquetEnquiry::whereMonth('created_at', now()->month)
                ->whereYear('created_at', now()->year)->count(),
        ];

        return view('banquet::enquiries.index', compact('stats'));
    }

    public function datatable(Request $request)
    {
        $query = BanquetEnquiry::query();

        return DataTables::of($query)
            ->filter(function ($query) use ($request) {
                if ($search = $request->input('search.value')) {
                    $query->where(function ($q) use ($search) {
                        $q->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%")
                            ->orWhere('company', 'like', "%{$search}%");
                    });
                }
            })
            ->addColumn('event_dates_formatted', function ($enquiry) {
                $start = $enquiry->event_date;
                $end = $enquiry->event_end_date ?? $enquiry->event_date;

                if (! $start) {
                    return '—';
                }

                if (! $end || $start->isSameDay($end)) {
                    return $start->format('M d, Y').' <span class="badge bg-light text-dark">Single day</span>';
                }

                return $start->format('M d, Y').' – '.$end->format('M d, Y');
            })
            ->orderColumn('event_dates_formatted', 'event_date $1')
            ->addColumn('status_badge', function ($enquiry) {
                $colors = [
                    'new' => 'warning', 'contacted' => 'info', 'quoted' => 'primary',
                    'confirmed' => 'success', 'lost' => 'danger',
                    'Pending' => 'warning', 'Contacted' => 'info', 'Converted' => 'success', 'Closed' => 'secondary',
                ];
                $color = $colors[$enquiry->status] ?? 'secondary';

                return '<span class="badge bg-'.$color.' rounded-pill px-3">'.$enquiry->status.'</span>';
            })
            ->addColumn('created_at_formatted', function ($enquiry) {
                return $enquiry->created_at->format('M d, Y h:i A');
            })
            ->addColumn('actions', function ($enquiry) {
                return view('banquet::enquiries.partials.actions', compact('enquiry'))->render();
            })
            ->rawColumns(['status_badge', 'event_dates_formatted', 'actions'])
            ->make(true);
    }

    public function show($id)
    {
        $enquiry = BanquetEnquiry::with(['convertedOrder', 'assignedTo'])->findOrFail($id);
        $staff = User::query()->where('status', 'active')->orderBy('name')->get(['id', 'name']);

        return view('banquet::enquiries.show', compact('enquiry', 'staff'));
    }

    public function downloadPdf($id, BanquetEnquiryPdfService $pdfService)
    {
        $enquiry = BanquetEnquiry::findOrFail($id);
        $path = $pdfService->generate($enquiry);

        $enquiry->update(['pdf_path' => $path]);

        return Storage::disk('local')->download($path, $pdfService->downloadName($enquiry));
    }

    public function downloadDocx($id, BanquetEnquiryDocxService $docxService)
    {
        $enquiry = BanquetEnquiry::findOrFail($id);
        $path = $docxService->generate($enquiry);

        $enquiry->update(['docx_path' => $path]);

        return Storage::disk('local')->download($path, $docxService->downloadName($enquiry));
    }

    public function regenerateDocuments($id, BanquetEnquiryPdfService $pdfService, BanquetEnquiryDocxService $docxService)
    {
        $enquiry = BanquetEnquiry::findOrFail($id);
        $pdfPath = $pdfService->generate($enquiry);
        $docxPath = $docxService->generate($enquiry);

        $enquiry->update([
            'pdf_path' => $pdfPath,
            'docx_path' => $docxPath,
            'documents_generated_at' => now(),
        ]);

        return back()->with('success', 'PDF and Word documents regenerated.');
    }

    public function resendEmail($id)
    {
        $enquiry = BanquetEnquiry::findOrFail($id);

        $enquiry->update([
            'email_status' => 'queued',
            'email_failed' => false,
            'email_error' => null,
        ]);

        try {
            SendBanquetEnquiryEmail::dispatch($enquiry);
        } catch (\Throwable $e) {
            $enquiry->update([
                'email_status' => 'failed',
                'email_failed' => true,
                'email_error' => mb_substr($e->getMessage(), 0, 2000),
            ]);

            Log::error('Banquet enquiry email resend could not be queued', [
                'enquiry_id' => $enquiry->id,
                'error' => $e->getMessage(),
            ]);

            return back()->with('error', 'The enquiry email could not be queued.');
        }

        return back()->with('success', 'The enquiry email has been queued for resend.');
    }

    public function updateStatus(Request $request, $id)
    {
        $enquiry = BanquetEnquiry::findOrFail($id);

        $validated = $request->validate([
            'status' => 'required|in:new,contacted,quoted,confirmed,lost,Pending,Contacted,Converted,Closed',
        ]);

        $enquiry->update($validated);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['status' => $enquiry->status, 'message' => 'Status updated successfully.']);
        }

        return redirect()->route('banquet.enquiries.show', $id)
            ->with('success', 'Enquiry status updated to '.$validated['status'].'.');
    }

    public function updateFollowUp(Request $request, $id)
    {
        $enquiry = BanquetEnquiry::findOrFail($id);

        $validated = $request->validate([
            'assigned_to' => 'nullable|exists:users,id',
            'first_contacted_at' => 'nullable|date',
            'site_visit_at' => 'nullable|date',
            'quotation_sent_at' => 'nullable|date',
            'outcome' => 'nullable|in:pending,confirmed,lost,quoted',
            'admin_notes' => 'nullable|string|max:5000',
        ]);

        $enquiry->update($validated);

        return redirect()->route('banquet.enquiries.show', $id)
            ->with('success', 'Sales follow-up updated successfully.');
    }

    public function updateNotes(Request $request, $id)
    {
        $enquiry = BanquetEnquiry::findOrFail($id);

        $validated = $request->validate([
            'admin_notes' => 'nullable|string',
        ]);

        $enquiry->update($validated);

        return redirect()->route('banquet.enquiries.show', $id)
            ->with('success', 'Notes updated successfully.');
    }

    public function convertToOrder(Request $request, $id)
    {
        $enquiry = BanquetEnquiry::with('convertedOrder')->findOrFail($id);

        if ($enquiry->convertedOrder) {
            return redirect()->route('banquet.enquiries.show', $id)
                ->with('error', 'This enquiry has already been converted.');
        }

        $validated = $request->validate([
            'preparation_date' => 'required|date',
            'status' => 'required|in:Pending,Confirmed,Cancelled,Completed',
            'hall_rental_fees' => 'nullable|numeric|min:0',
            'department' => 'nullable|string|max:255',
        ]);

        try {
            return DB::transaction(function () use ($enquiry, $validated) {
                $customer = Customer::firstOrCreate(
                    ['email' => $enquiry->email],
                    [
                        'name' => $enquiry->name,
                        'phone' => $enquiry->phone,
                        'organization' => $enquiry->company,
                    ]
                );

                $order = BanquetOrder::create([
                    'order_id' => $this->generateOrderId(),
                    'preparation_date' => $validated['preparation_date'],
                    'customer_id' => $customer->id,
                    'contact_person_name' => $enquiry->name,
                    'contact_person_phone' => $enquiry->phone,
                    'contact_person_email' => $enquiry->email,
                    'department' => $validated['department'],
                    'hall_rental_fees' => $validated['hall_rental_fees'] ?? 0,
                    'total_revenue' => $validated['hall_rental_fees'] ?? 0,
                    'status' => $validated['status'],
                ]);

                $enquiry->update([
                    'converted_to_order_id' => $order->id,
                    'status' => 'Converted',
                ]);

                return redirect()->route('banquet.orders.add-day', $order->order_id)
                    ->with('success', 'Enquiry converted to order #'.$order->order_id.'. Please add event days.');
            });
        } catch (\Exception $e) {
            Log::error('Enquiry conversion failed: '.$e->getMessage());

            return back()->withInput()->with('error', 'Failed to convert enquiry: '.$e->getMessage());
        }
    }

    private function generateOrderId()
    {
        $latestOrder = BanquetOrder::latest('id')->first();
        $nextId = $latestOrder ? $latestOrder->id + 1 : 1;

        return sprintf('%04d-%d', $nextId, now()->year);
    }

    public function destroy($id)
    {
        $enquiry = BanquetEnquiry::findOrFail($id);
        $enquiry->delete();

        return redirect()->route('banquet.enquiries.index')
            ->with('success', 'Enquiry deleted successfully.');
    }
}
