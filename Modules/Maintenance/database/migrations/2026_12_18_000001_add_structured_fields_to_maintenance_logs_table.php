<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('maintenance_logs', function (Blueprint $table) {
            $table->string('branch', 50)->default('primary')->after('location');
            $table->string('urgency', 20)->nullable()->after('priority');
            $table->boolean('urgency_to_set')->default(false)->after('urgency');
            $table->unsignedBigInteger('assigned_to')->nullable()->after('urgency_to_set');
            $table->boolean('affects_room_availability')->default(false)->after('assigned_to');
            $table->unsignedBigInteger('room_unit_id')->nullable()->after('affects_room_availability');
            $table->timestamp('awaiting_quotation_since')->nullable()->after('room_unit_id');
            $table->timestamp('awaiting_approval_since')->nullable()->after('awaiting_quotation_since');
            $table->date('expected_completion_date')->nullable()->after('awaiting_approval_since');
            $table->string('vendor')->nullable()->after('expected_completion_date');
            $table->string('quotation_reference')->nullable()->after('vendor');
            $table->decimal('estimated_cost', 15, 2)->nullable()->after('quotation_reference');
            $table->decimal('quoted_cost', 15, 2)->nullable()->after('estimated_cost');
            $table->decimal('approved_cost', 15, 2)->nullable()->after('quoted_cost');
            $table->decimal('actual_cost', 15, 2)->nullable()->after('approved_cost');
            $table->timestamp('prioritised_at')->nullable()->after('actual_cost');
            $table->unsignedBigInteger('prioritised_by')->nullable()->after('prioritised_at');
            $table->string('import_source', 100)->nullable()->after('prioritised_by');
            $table->unsignedInteger('import_row')->nullable()->after('import_source');

            $table->index('room_unit_id');
            $table->index(['import_source', 'import_row']);
        });

        Schema::table('maintenance_logs', function (Blueprint $table) {
            $table->string('status', 40)->default('new')->change();
        });

        // Existing rows were created before urgency existed. Flag them for triage
        // instead of inventing a Critical/Urgent/Normal level.
        DB::table('maintenance_logs')
            ->whereNull('urgency')
            ->update(['urgency_to_set' => true]);

        // Keep legacy costs visible in the new cost implication helper.
        DB::table('maintenance_logs')
            ->whereNotNull('cost_of_fixing')
            ->whereNull('actual_cost')
            ->update(['actual_cost' => DB::raw('cost_of_fixing')]);
    }

    public function down(): void
    {
        DB::table('maintenance_logs')
            ->whereIn('status', [
                'awaiting_quotation', 'awaiting_approval', 'approved',
                'on_hold_materials', 'on_hold_management',
            ])
            ->update(['status' => 'in_progress']);

        Schema::table('maintenance_logs', function (Blueprint $table) {
            $table->enum('status', ['new', 'in_progress', 'completed', 'cancelled'])->default('new')->change();
        });

        $foreignKeys = array_column(Schema::getForeignKeys('maintenance_logs'), 'name');

        Schema::table('maintenance_logs', function (Blueprint $table) use ($foreignKeys) {
            if (in_array('maintenance_logs_assigned_to_foreign', $foreignKeys, true)) {
                $table->dropForeign('maintenance_logs_assigned_to_foreign');
            }
            if (in_array('maintenance_logs_prioritised_by_foreign', $foreignKeys, true)) {
                $table->dropForeign('maintenance_logs_prioritised_by_foreign');
            }
        });

        Schema::table('maintenance_logs', function (Blueprint $table) {
            $table->dropIndex(['room_unit_id']);
            $table->dropIndex(['import_source', 'import_row']);
            $table->dropColumn([
                'branch',
                'urgency',
                'urgency_to_set',
                'assigned_to',
                'affects_room_availability',
                'room_unit_id',
                'awaiting_quotation_since',
                'awaiting_approval_since',
                'expected_completion_date',
                'vendor',
                'quotation_reference',
                'estimated_cost',
                'quoted_cost',
                'approved_cost',
                'actual_cost',
                'prioritised_at',
                'prioritised_by',
                'import_source',
                'import_row',
            ]);
        });
    }
};
