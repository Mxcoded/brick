<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('banquet_departments')) {
            Schema::create('banquet_departments', function (Blueprint $table) {
                $table->id();
                $table->string('code', 40)->unique();
                $table->string('name');
                $table->string('email')->nullable();
                $table->json('default_instructions')->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('banquet_beo_revisions')) {
            Schema::create('banquet_beo_revisions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('banquet_order_id')->constrained('banquet_orders')->cascadeOnDelete();
                $table->unsignedInteger('revision_no');
                $table->string('status', 20)->default('current');
                $table->string('snapshot_hash', 64)->nullable();
                $table->json('snapshot');
                $table->text('change_summary')->nullable();
                $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('generated_at')->nullable();
                $table->string('pdf_path')->nullable();
                $table->string('docx_path')->nullable();
                $table->timestamp('superseded_at')->nullable();
                $table->foreignId('superseded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['banquet_order_id', 'revision_no']);
                $table->index(['banquet_order_id', 'status']);
            });
        }

        if (! Schema::hasTable('banquet_beo_shares')) {
            Schema::create('banquet_beo_shares', function (Blueprint $table) {
                $table->id();
                $table->foreignId('banquet_beo_revision_id')->constrained('banquet_beo_revisions')->cascadeOnDelete();
                $table->string('department_code', 40);
                $table->string('department_name');
                $table->string('email');
                $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('sent_at')->nullable();
                $table->string('acknowledgement_token', 64)->nullable()->unique();
                $table->string('acknowledged_name')->nullable();
                $table->timestamp('acknowledged_at')->nullable();
                $table->timestamps();
            });
        }

        Schema::table('banquet_orders', function (Blueprint $table) {
            if (! Schema::hasColumn('banquet_orders', 'tin_number')) {
                $table->string('tin_number', 50)->nullable();
            }
            if (! Schema::hasColumn('banquet_orders', 'guarantee_letter_attached')) {
                $table->boolean('guarantee_letter_attached')->default(false);
            }
            if (! Schema::hasColumn('banquet_orders', 'guest_account_no')) {
                $table->string('guest_account_no', 100)->nullable();
            }
            if (! Schema::hasColumn('banquet_orders', 'wifi_password')) {
                $table->string('wifi_password', 100)->nullable();
            }
            if (! Schema::hasColumn('banquet_orders', 'av_requirements')) {
                $table->text('av_requirements')->nullable();
            }
            if (! Schema::hasColumn('banquet_orders', 'parking_arrangement')) {
                $table->text('parking_arrangement')->nullable();
            }
            if (! Schema::hasColumn('banquet_orders', 'billing_instructions')) {
                $table->text('billing_instructions')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('banquet_orders', function (Blueprint $table) {
            $columns = [
                'tin_number', 'guarantee_letter_attached', 'guest_account_no',
                'wifi_password', 'av_requirements', 'parking_arrangement', 'billing_instructions',
            ];

            foreach ($columns as $column) {
                if (Schema::hasColumn('banquet_orders', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::dropIfExists('banquet_beo_shares');
        Schema::dropIfExists('banquet_beo_revisions');
        Schema::dropIfExists('banquet_departments');
    }
};
