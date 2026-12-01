<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Recover settings saved while the branding form still exposed a free-text
     * domain field. When exactly one legacy domain exists, its non-empty values
     * are promoted to the global settings row.
     */
    public function up(): void
    {
        $domains = DB::table('settings')
            ->whereNotNull('domain')
            ->whereNotNull('value')
            ->where('value', '!=', '')
            ->distinct()
            ->pluck('domain');

        if ($domains->count() !== 1) {
            return;
        }

        $domain = $domains->first();
        $globalKeys = DB::table('settings')->whereNull('domain')->pluck('key')->all();

        DB::table('settings')
            ->where('domain', $domain)
            ->whereNotNull('value')
            ->where('value', '!=', '')
            ->whereNotIn('key', $globalKeys)
            ->orderBy('id')
            ->get()
            ->each(function ($setting) {
                DB::table('settings')->insert([
                    'key' => $setting->key,
                    'domain' => null,
                    'value' => $setting->value,
                    'type' => $setting->type,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });
    }

    /**
     * Data recovery only; no automatic reversal is safe because the original
     * scoped rows are left intact.
     */
    public function down(): void
    {
        //
    }
};
