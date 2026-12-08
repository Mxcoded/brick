<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rate_codes', function (Blueprint $table) {
            $table->string('cancellation_type', 30)->default('standard')->after('description');
            $table->string('cancellation_charge_rule', 30)->default('standard')->after('cancellation_type');
            $table->unsignedSmallInteger('cancellation_cutoff_hours')->nullable()->after('cancellation_charge_rule');
            $table->text('cancellation_terms')->nullable()->after('cancellation_cutoff_hours');
        });
    }

    public function down(): void
    {
        Schema::table('rate_codes', function (Blueprint $table) {
            $table->dropColumn([
                'cancellation_type',
                'cancellation_charge_rule',
                'cancellation_cutoff_hours',
                'cancellation_terms',
            ]);
        });
    }
};
