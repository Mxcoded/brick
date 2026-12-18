<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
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

        Schema::create('maintenance_log_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('maintenance_log_id')->constrained('maintenance_logs')->cascadeOnDelete();
            $table->foreignId('maintenance_location_id')->constrained('maintenance_locations')->cascadeOnDelete();
            $table->string('status', 40)->default('new');
            $table->text('notes')->nullable();
            $table->date('completed_date')->nullable();
            $table->timestamps();

            $table->unique(['maintenance_log_id', 'maintenance_location_id'], 'maintenance_log_location_unique');
            $table->index(['maintenance_location_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenance_log_locations');
        Schema::dropIfExists('maintenance_locations');
    }
};
