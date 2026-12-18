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
                // No FK constraints: legacy production users/maintenance_logs
                // tables may use incompatible primary-key types. Application
                // cleanup in MaintenanceLog::booted() handles deletion.
                $table->unsignedBigInteger('maintenance_log_id');
                $table->unsignedBigInteger('user_id')->nullable();
                $table->text('body');
                $table->timestamps();

                $table->index(['maintenance_log_id', 'created_at']);
            });
        } else {
            $this->ensureIndex('maintenance_log_notes', ['maintenance_log_id', 'created_at']);
        }

        if (! Schema::hasTable('maintenance_log_attachments')) {
            Schema::create('maintenance_log_attachments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('maintenance_log_id');
                $table->unsignedBigInteger('uploaded_by')->nullable();
                $table->string('type', 30)->default('document');
                $table->string('original_name');
                $table->string('path');
                $table->string('mime_type')->nullable();
                $table->unsignedBigInteger('size')->nullable();
                $table->timestamps();

                $table->index('maintenance_log_id');
                $table->index(['maintenance_log_id', 'type']);
            });
        } else {
            $this->ensureIndex('maintenance_log_attachments', ['maintenance_log_id']);
            $this->ensureIndex('maintenance_log_attachments', ['maintenance_log_id', 'type']);
        }

        if (! Schema::hasTable('maintenance_log_events')) {
            Schema::create('maintenance_log_events', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('maintenance_log_id');
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('type', 40);
                $table->string('from_value', 100)->nullable();
                $table->string('to_value', 100)->nullable();
                $table->text('reason')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();

                $table->index('maintenance_log_id');
                $table->index(['maintenance_log_id', 'type']);
            });
        } else {
            $this->ensureIndex('maintenance_log_events', ['maintenance_log_id']);
            $this->ensureIndex('maintenance_log_events', ['maintenance_log_id', 'type']);
        }

        if (! Schema::hasTable('maintenance_report_sends')) {
            Schema::create('maintenance_report_sends', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('generated_by')->nullable();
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
        } else {
            $this->ensureIndex('maintenance_report_sends', ['trigger', 'sent_at']);
        }
    }

    private function ensureIndex(string $table, array $columns): void
    {
        $name = $table.'_'.implode('_', $columns).'_index';

        if (Schema::hasIndex($table, $name) || Schema::hasIndex($table, $columns)) {
            return;
        }

        // A failed Laravel MySQL create can leave the table behind after the
        // CREATE TABLE statement but before later index commands ran.
        Schema::table($table, function (Blueprint $blueprint) use ($columns, $name) {
            $blueprint->index($columns, $name);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenance_report_sends');
        Schema::dropIfExists('maintenance_log_events');
        Schema::dropIfExists('maintenance_log_attachments');
        Schema::dropIfExists('maintenance_log_notes');
    }
};
