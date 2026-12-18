<?php

namespace Modules\Maintenance\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Modules\Maintenance\Models\MaintenanceLocation;

class MaintenanceLocationController extends Controller
{
    public function index(Request $request)
    {
        $branch = $request->query('branch');
        $locations = MaintenanceLocation::query()
            ->when($branch, fn ($q) => $q->where('branch', $branch))
            ->orderBy('branch')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
        $branches = MaintenanceLocation::branchOptions();

        return view('maintenance::locations.index', compact('locations', 'branches', 'branch'));
    }

    public function store(Request $request)
    {
        $validated = $this->validated($request);

        MaintenanceLocation::create($validated + ['is_active' => $request->boolean('is_active', true)]);

        return back()->with('success', 'Location added.');
    }

    public function update(Request $request, MaintenanceLocation $location)
    {
        $validated = $this->validated($request, $location);
        $validated['is_active'] = $request->boolean('is_active');

        $location->update($validated);

        return back()->with('success', 'Location updated.');
    }

    public function destroy(MaintenanceLocation $location)
    {
        $location->delete();

        return back()->with('success', 'Location removed.');
    }

    private function validated(Request $request, ?MaintenanceLocation $location = null): array
    {
        return $request->validate([
            'branch' => 'required|string|in:'.implode(',', array_keys(MaintenanceLocation::branchOptions())),
            'name' => [
                'required',
                'string',
                'max:150',
                Rule::unique('maintenance_locations', 'name')
                    ->where(fn ($q) => $q->where('branch', $request->input('branch')))
                    ->ignore($location?->id)
                    ->whereNull('deleted_at'),
            ],
            'code' => 'nullable|string|max:50',
            'type' => 'nullable|in:unit,common_area,office,other',
            'sort_order' => 'nullable|integer|min:0|max:100000',
            'is_active' => 'nullable|boolean',
        ]);
    }
}
