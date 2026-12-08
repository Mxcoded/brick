<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            $table->string('cancellation_type', 30)->default('standard')->after('city_ledger_account_id');
            $table->string('cancellation_charge_rule', 30)->default('standard')->after('cancellation_type');
            $table->unsignedSmallInteger('cancellation_cutoff_hours')->nullable()->after('cancellation_charge_rule');
            $table->text('cancellation_terms')->nullable()->after('cancellation_cutoff_hours');

            $table->string('guarantee_type', 30)->nullable()->after('cancellation_terms');
            $table->string('guarantee_status', 30)->nullable()->after('guarantee_type');
            $table->text('guarantee_note')->nullable()->after('guarantee_status');
            $table->decimal('deposit_amount', 12, 2)->default(0)->after('guarantee_note');

            $table->text('no_show_contact_note')->nullable()->after('deposit_amount');
            $table->timestamp('no_show_contacted_at')->nullable()->after('no_show_contact_note');
            $table->foreignId('no_show_contacted_by')->nullable()->after('no_show_contacted_at')->constrained('users')->nullOnDelete();
            $table->timestamp('no_show_charge_posted_at')->nullable()->after('no_show_contacted_by');

            $table->decimal('early_departure_charge', 12, 2)->default(0)->after('no_show_charge_posted_at');
            $table->boolean('early_departure_waived')->default(false)->after('early_departure_charge');
            $table->text('early_departure_note')->nullable()->after('early_departure_waived');
            $table->foreignId('early_departure_approved_by')->nullable()->after('early_departure_note')->constrained('users')->nullOnDelete();

            $table->timestamp('cancelled_at')->nullable()->after('early_departure_approved_by');
            $table->foreignId('cancelled_by')->nullable()->after('cancelled_at')->constrained('users')->nullOnDelete();
            $table->decimal('cancellation_charge_amount', 12, 2)->default(0)->after('cancelled_by');
            $table->string('cancellation_charge_type', 30)->nullable()->after('cancellation_charge_amount');
            $table->text('cancellation_reason')->nullable()->after('cancellation_charge_type');
            $table->string('cancellation_channel', 30)->nullable()->after('cancellation_reason');
        });
    }

    public function down(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            $table->dropForeign(['no_show_contacted_by']);
            $table->dropForeign(['early_departure_approved_by']);
            $table->dropForeign(['cancelled_by']);
            $table->dropColumn([
                'cancellation_type',
                'cancellation_charge_rule',
                'cancellation_cutoff_hours',
                'cancellation_terms',
                'guarantee_type',
                'guarantee_status',
                'guarantee_note',
                'deposit_amount',
                'no_show_contact_note',
                'no_show_contacted_at',
                'no_show_contacted_by',
                'no_show_charge_posted_at',
                'early_departure_charge',
                'early_departure_waived',
                'early_departure_note',
                'early_departure_approved_by',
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
