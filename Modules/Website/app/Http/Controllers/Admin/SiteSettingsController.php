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
        $this->promoteLegacyDomainSettings();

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

        foreach (SiteSettingDefinitions::all() as $key => $definition) {
            $existing = Settings::query()->where('key', $key)->whereNull('domain');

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

                // Do not create dozens of empty rows, but do allow an existing
                // value to be cleared intentionally.
                if ($value === null && ! $existing->exists()) {
                    continue;
                }
            }

            Settings::updateOrCreate(
                ['key' => $key, 'domain' => null],
                ['value' => $value, 'type' => $definition['type'] === 'image' ? 'image' : 'string']
            );
        }

        flush_site_settings();

        return redirect()->route('website.admin.settings.branding')
            ->with('success', 'Branding settings updated successfully.');
    }

    /**
     * Recover values saved before domain scoping was removed from this form.
     *
     * If a single legacy domain holds values that have no global counterpart,
     * copy the non-empty values into the global settings so the website and
     * the admin form can see them again.
     */
    private function promoteLegacyDomainSettings(): void
    {
        $domains = Settings::query()
            ->whereNotNull('domain')
            ->whereNotNull('value')
            ->where('value', '!=', '')
            ->distinct()
            ->pluck('domain');

        if ($domains->count() !== 1) {
            return;
        }

        $domain = $domains->first();
        $globalKeys = Settings::query()->whereNull('domain')->pluck('key')->all();
        $moved = false;

        Settings::query()
            ->where('domain', $domain)
            ->whereNotNull('value')
            ->where('value', '!=', '')
            ->whereNotIn('key', $globalKeys)
            ->get()
            ->each(function (Settings $setting) use (&$moved) {
                Settings::updateOrCreate(
                    ['key' => $setting->key, 'domain' => null],
                    ['value' => $setting->value, 'type' => $setting->type]
                );
                $moved = true;
            });

        if ($moved) {
            flush_site_settings();
        }
    }
}
