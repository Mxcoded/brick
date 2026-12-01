<?php

namespace Modules\Website\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Website\Models\Policy;

class PolicyController extends Controller
{
    public function index(): View
    {
        $policies = Policy::orderBy('title')->get();

        return view('website::admin.policies.index', compact('policies'));
    }

    public function edit(Policy $policy): View
    {
        return view('website::admin.policies.edit', compact('policy'));
    }

    public function update(Request $request, Policy $policy): RedirectResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'body' => 'required|string',
            'status' => 'required|in:draft,published',
            'is_draft' => 'nullable|boolean',
        ]);

        $validated['is_draft'] = $request->boolean('is_draft');
        $policy->update($validated);

        return redirect()->route('website.admin.policies.edit', $policy)
            ->with('success', 'Policy updated successfully.');
    }
}
