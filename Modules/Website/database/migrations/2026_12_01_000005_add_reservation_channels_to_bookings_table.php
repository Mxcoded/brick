<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('source_channel', 30)->default('direct')->after('source');
            $table->decimal('agreed_total', 12, 2)->default(0)->after('source_channel');
            $table->decimal('discount_amount', 12, 2)->default(0)->after('agreed_total');
            $table->string('meal_plan', 100)->nullable()->after('discount_amount');
            $table->unsignedInteger('guest_count')->default(1)->after('meal_plan');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn([
                'source_channel',
                'agreed_total',
                'discount_amount',
                'meal_plan',
                'guest_count',
            ]);
        });
    }
};
