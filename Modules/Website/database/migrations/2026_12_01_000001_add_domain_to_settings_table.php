<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->string('domain')->nullable()->after('key');
            $table->dropUnique(['key']);
            $table->unique(['key', 'domain'], 'settings_key_domain_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Domain-specific overrides cannot survive a return to a globally
        // unique key, so remove them before restoring the original index.
        DB::table('settings')->whereNotNull('domain')->delete();

        Schema::table('settings', function (Blueprint $table) {
            $table->dropUnique('settings_key_domain_unique');
            $table->unique(['key'], 'settings_key_unique');
            $table->dropColumn('domain');
        });
    }
};
