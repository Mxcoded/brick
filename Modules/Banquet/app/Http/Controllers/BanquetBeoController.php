<?php

namespace Modules\Banquet\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Storage;
use Modules\Banquet\Models\BanquetBeoRevision;
use Modules\Banquet\Models\BanquetBeoShare;
use Modules\Banquet\Models\BanquetDepartment;
use Modules\Banquet\Models\BanquetOrder;
use Modules\Banquet\Services\BanquetBeoData;
use Modules\Banquet\Services\BanquetBeoService;

class BanquetBeoController extends Controller
{
    public function form($order_id, BanquetBeoData $data)
    {
        $order = BanquetOrder::with(['customer', 'eventDays.menuItems', 'eventDays.venue', 'eventDays.style', 'payments', 'beoRevisions.shares'])
            ->where('order_id', $order_id)
            ->firstOrFail();

        $latest = $order->beoRevisions()->first();
        $document = $latest?->snapshot ?: $data->build($order);
        $departments = BanquetDepartment::where('is_active', true)->orderBy('sort_order')->get();
        $blocks = $departments->where('is_block', true)->values();

        return view('banquet::beo.form', compact('order', 'latest', 'document', 'departments', 'blocks'));
    }

    public function generate(Request $request, $order_id, BanquetBeoService $service)
    {
        $validated = $request->validate([
            'agenda' => 'nullable|string|max:5000',
            'distribution' => 'nullable|array',
            'distribution.*' => 'string|exists:banquet_departments,code',
            'department_instructions' => 'nullable|array',
            'department_instructions.*' => 'nullable|string|max:5000',
            'tin_number' => 'nullable|string|max:50',
            'guarantee_letter_attached' => 'nullable|boolean',
            'guest_account_no' => 'nullable|string|max:100',
            'wifi_password' => 'nullable|string|max:100',
            'av_requirements' => 'nullable|string|max:2000',
            'parking_arrangement' => 'nullable|string|max:2000',
            'billing_instructions' => 'nullable|string|max:2000',
        ]);

        $order = BanquetOrder::where('order_id', $order_id)->firstOrFail();
        $order->update([
            'tin_number' => $validated['tin_number'] ?? null,
            'guarantee_letter_attached' => $request->boolean('guarantee_letter_attached'),
            'guest_account_no' => $validated['guest_account_no'] ?? null,
            'wifi_password' => $validated['wifi_password'] ?? null,
            'av_requirements' => $validated['av_requirements'] ?? null,
            'parking_arrangement' => $validated['parking_arrangement'] ?? null,
            'billing_instructions' => $validated['billing_instructions'] ?? null,
        ]);

        $revision = $service->generate($order->fresh(), $validated, $request->user());

        return redirect()->route('banquet.orders.show', $order_id)
            ->with('success', 'BEO revision '.$revision->revision_no.' generated.');
    }

    public function pdf($order_id, BanquetBeoRevision $revision)
    {
        $this->ensureRevision($order_id, $revision);

        return Storage::disk('local')->download($revision->pdf_path, 'BEO-'.$order_id.'-rev-'.$revision->revision_no.'.pdf');
    }

    public function docx($order_id, BanquetBeoRevision $revision)
    {
        $this->ensureRevision($order_id, $revision);

        return Storage::disk('local')->download($revision->docx_path, 'BEO-'.$order_id.'-rev-'.$revision->revision_no.'.docx');
    }

    public function share(Request $request, $order_id, BanquetBeoRevision $revision, BanquetBeoService $service)
    {
        $this->ensureRevision($order_id, $revision);

        $validated = $request->validate([
            'departments' => 'required|array|min:1',
            'departments.*' => 'string|exists:banquet_departments,code',
        ]);

        $shares = $service->share($revision, $validated['departments'], $request->user());

        if ($shares === []) {
            return back()->with('error', 'No department email addresses are configured.');
        }

        return back()->with('success', 'BEO sent to '.count($shares).' department recipient(s).');
    }

    public function departments()
    {
        $departments = BanquetDepartment::orderBy('sort_order')->get();

        return view('banquet::beo.departments', compact('departments'));
    }

    public function updateDepartments(Request $request)
    {
        $validated = $request->validate([
            'departments' => 'required|array',
            'departments.*.id' => 'required|exists:banquet_departments,id',
            'departments.*.name' => 'required|string|max:255',
            'departments.*.email' => 'nullable|string|max:500',
            'departments.*.default_instructions' => 'nullable|string|max:5000',
        ]);

        foreach ($validated['departments'] as $row) {
            $department = BanquetDepartment::find($row['id']);
            $department?->update([
                'name' => $row['name'],
                'email' => $row['email'] ?? null,
                'default_instructions' => array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $row['default_instructions'] ?? '') ?: []))),
            ]);
        }

        return back()->with('success', 'Department contacts and templates updated.');
    }

    public function showShare(string $token)
    {
        $share = BanquetBeoShare::with('revision.order')->where('acknowledgement_token', $token)->firstOrFail();

        return view('banquet::beo.public', compact('share'));
    }

    public function acknowledge(Request $request, string $token, BanquetBeoService $service)
    {
        $share = BanquetBeoShare::where('acknowledgement_token', $token)->firstOrFail();
        $validated = $request->validate(['name' => 'required|string|max:255']);

        $service->acknowledge($share, $validated['name']);

        return back()->with('success', 'Thank you. Your acknowledgement has been recorded.');
    }

    public function sharedDownload(string $token, string $type)
    {
        $share = BanquetBeoShare::with('revision')->where('acknowledgement_token', $token)->firstOrFail();
        $revision = $share->revision;
        $path = $type === 'docx' ? $revision->docx_path : $revision->pdf_path;

        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path, 'BEO-'.$revision->order->order_id.'-rev-'.$revision->revision_no.'.'.($type === 'docx' ? 'docx' : 'pdf'));
    }

    private function ensureRevision($orderId, BanquetBeoRevision $revision): void
    {
        abort_unless($revision->order->order_id === $orderId, 404);
    }
}
