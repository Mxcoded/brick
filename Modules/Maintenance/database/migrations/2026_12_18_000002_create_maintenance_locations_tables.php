<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Guarded because MySQL DDL is not transactional: a failed foreign key
        // in the second table leaves this first table in place on retry.
        if (! Schema::hasTable('maintenance_locations')) {
            Schema::create('maintenance_locations', function (Blueprint $table) {
                $table->id();
                $table->string('branch', 50)->default('primary');
                $table->string('name', 150);
                $table->string('code', 50)->nullable();
                $table->string('type', 30)->nullable();
                $table->boolean('is_active')->default(true);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
                $table->softDeletes();

                $table->unique(['branch', 'name']);
                $table->index(['branch', 'is_active']);
            });
        }

        if (! Schema::hasTable('maintenance_log_locations')) {
            Schema::create('maintenance_log_locations', function (Blueprint $table) {
                $table->id();
                // No FK constraint here: on some deployed databases the legacy
                // maintenance_logs.id column is not bigint unsigned. Application
                // cleanup in MaintenanceLog::booted() removes child rows.
                $table->unsignedBigInteger('maintenance_log_id');
                $table->foreignId('maintenance_location_id')->constrained('maintenance_locations')->cascadeOnDelete();
                $table->string('status', 40)->default('new');
                $table->text('notes')->nullable();
                $table->date('completed_date')->nullable();
                $table->timestamps();

                $table->index('maintenance_log_id');
                $table->unique(['maintenance_log_id', 'maintenance_location_id'], 'maintenance_log_location_unique');
                $table->index(['maintenance_location_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenance_log_locations');
        Schema::dropIfExists('maintenance_locations');
    }
};
