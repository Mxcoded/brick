<?php

namespace Modules\Website\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\SiteSettingDefinitions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Website\Models\Settings;

class SiteSettingsController extends Controller
{
    /**
     * Show the branding and legal settings form.
     */
    public function index(): View
    {
        $definitions = SiteSettingDefinitions::all();
        $values = Settings::query()
            ->whereNull('domain')
            ->pluck('value', 'key')
            ->toArray();

        return view('website::admin.settings.branding', compact('definitions', 'values'));
    }

    /**
     * Persist branding and legal settings for a domain (or globally).
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate(SiteSettingDefinitions::validationRules());

        $domain = trim((string) ($validated['domain'] ?? ''));
        $domain = $domain !== '' ? strtolower($domain) : null;

        foreach (SiteSettingDefinitions::all() as $key => $definition) {
            if ($definition['type'] === 'boolean') {
                $value = $request->boolean($key) ? '1' : '0';
            } elseif ($definition['type'] === 'image') {
                if (! $request->hasFile($key)) {
                    continue;
                }

                $value = $request->file($key)->store('settings', 'public');
            } elseif (! array_key_exists($key, $validated)) {
                continue;
            } else {
                $value = trim((string) ($validated[$key] ?? ''));
                $value = $value === '' ? null : $value;
            }

            Settings::updateOrCreate(
                ['key' => $key, 'domain' => $domain],
                ['value' => $value, 'type' => $definition['type'] === 'image' ? 'image' : 'string']
            );
        }

        flush_site_settings();

        return redirect()->route('website.admin.settings.branding')
            ->with('success', 'Branding settings updated successfully.');
    }
}
