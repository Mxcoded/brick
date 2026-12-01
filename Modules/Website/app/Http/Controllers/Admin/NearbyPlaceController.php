<?php

namespace Modules\Website\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Website\Models\NearbyPlace;

class NearbyPlaceController extends Controller
{
    public function index(): View
    {
        $places = NearbyPlace::orderBy('branch')->orderBy('sort_order')->orderBy('name')->get();

        return view('website::admin.nearby-places.index', compact('places'));
    }

    public function create(): View
    {
        return view('website::admin.nearby-places.create');
    }

    public function store(Request $request): RedirectResponse
    {
        NearbyPlace::create($this->validated($request));

        return redirect()->route('website.admin.nearby-places.index')
            ->with('success', 'Nearby place added successfully.');
    }

    public function edit(NearbyPlace $nearbyPlace): View
    {
        return view('website::admin.nearby-places.edit', compact('nearbyPlace'));
    }

    public function update(Request $request, NearbyPlace $nearbyPlace): RedirectResponse
    {
        $nearbyPlace->update($this->validated($request));

        return redirect()->route('website.admin.nearby-places.index')
            ->with('success', 'Nearby place updated successfully.');
    }

    public function destroy(NearbyPlace $nearbyPlace): RedirectResponse
    {
        $nearbyPlace->delete();

        return redirect()->route('website.admin.nearby-places.index')
            ->with('success', 'Nearby place removed successfully.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'branch' => 'required|in:primary,secondary',
            'name' => 'required|string|max:255',
            'distance' => 'nullable|string|max:100',
            'unit' => 'nullable|string|max:50',
            'map_url' => 'nullable|url|max:2048',
            'sort_order' => 'nullable|integer|min:0|max:100000',
        ]) + ['sort_order' => (int) $request->input('sort_order', 0)];
    }
}
