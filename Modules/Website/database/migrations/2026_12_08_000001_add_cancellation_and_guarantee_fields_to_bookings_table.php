<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('cancellation_type', 30)->default('standard')->after('policy_acknowledged_at');
            $table->string('cancellation_charge_rule', 30)->default('standard')->after('cancellation_type');
            $table->unsignedSmallInteger('cancellation_cutoff_hours')->nullable()->after('cancellation_charge_rule');
            $table->text('cancellation_terms')->nullable()->after('cancellation_cutoff_hours');

            $table->string('payment_plan', 20)->nullable()->after('cancellation_terms');
            $table->decimal('deposit_amount', 12, 2)->default(0)->after('payment_plan');
            $table->timestamp('deposit_paid_at')->nullable()->after('deposit_amount');

            $table->string('guarantee_type', 30)->nullable()->after('deposit_paid_at');
            $table->string('guarantee_status', 30)->nullable()->after('guarantee_type');
            $table->text('guarantee_note')->nullable()->after('guarantee_status');

            $table->string('payment_link_token', 64)->nullable()->unique()->after('guarantee_note');
            $table->timestamp('payment_link_expires_at')->nullable()->after('payment_link_token');

            $table->timestamp('cancelled_at')->nullable()->after('payment_link_expires_at');
            $table->foreignId('cancelled_by')->nullable()->after('cancelled_at')->constrained('users')->nullOnDelete();
            $table->decimal('cancellation_charge_amount', 12, 2)->default(0)->after('cancelled_by');
            $table->string('cancellation_charge_type', 30)->nullable()->after('cancellation_charge_amount');
            $table->text('cancellation_reason')->nullable()->after('cancellation_charge_type');
            $table->string('cancellation_channel', 30)->nullable()->after('cancellation_reason');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropForeign(['cancelled_by']);
            $table->dropUnique(['payment_link_token']);
            $table->dropColumn([
                'cancellation_type',
                'cancellation_charge_rule',
                'cancellation_cutoff_hours',
                'cancellation_terms',
                'payment_plan',
                'deposit_amount',
                'deposit_paid_at',
                'guarantee_type',
                'guarantee_status',
                'guarantee_note',
                'payment_link_token',
                'payment_link_expires_at',
                'cancelled_at',
                'cancelled_by',
                'cancellation_charge_amount',
                'cancellation_charge_type',
                'cancellation_reason',
                'cancellation_channel',
            ]);
        });
    }
};
