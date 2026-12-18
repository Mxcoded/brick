<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('maintenance_log_notes')) {
            Schema::create('maintenance_log_notes', function (Blueprint $table) {
                $table->id();
                // See 000002 migration: avoid FK constraint on legacy maintenance_logs.id.
                $table->unsignedBigInteger('maintenance_log_id');
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->text('body');
                $table->timestamps();

                $table->index(['maintenance_log_id', 'created_at']);
            });
        }

        if (! Schema::hasTable('maintenance_log_attachments')) {
            Schema::create('maintenance_log_attachments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('maintenance_log_id');
                $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('type', 30)->default('document');
                $table->string('original_name');
                $table->string('path');
                $table->string('mime_type')->nullable();
                $table->unsignedBigInteger('size')->nullable();
                $table->timestamps();

                $table->index('maintenance_log_id');
                $table->index(['maintenance_log_id', 'type']);
            });
        }

        if (! Schema::hasTable('maintenance_log_events')) {
            Schema::create('maintenance_log_events', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('maintenance_log_id');
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('type', 40);
                $table->string('from_value', 100)->nullable();
                $table->string('to_value', 100)->nullable();
                $table->text('reason')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();

                $table->index('maintenance_log_id');
                $table->index(['maintenance_log_id', 'type']);
            });
        }

        if (! Schema::hasTable('maintenance_report_sends')) {
            Schema::create('maintenance_report_sends', function (Blueprint $table) {
                $table->id();
                $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('trigger', 20)->default('manual');
                $table->json('filters')->nullable();
                $table->json('recipients')->nullable();
                $table->string('subject')->nullable();
                $table->string('pdf_path')->nullable();
                $table->string('xlsx_path')->nullable();
                $table->string('status', 20)->default('pending');
                $table->text('error')->nullable();
                $table->timestamp('sent_at')->nullable();
                $table->timestamps();

                $table->index(['trigger', 'sent_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenance_report_sends');
        Schema::dropIfExists('maintenance_log_events');
        Schema::dropIfExists('maintenance_log_attachments');
        Schema::dropIfExists('maintenance_log_notes');
    }
};
