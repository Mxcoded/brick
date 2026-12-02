<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('banquet_enquiries', function (Blueprint $table) {
            $table->timestamp('consent_at')->nullable()->after('submitted_at');
            $table->string('email_status', 30)->default('pending')->after('consent_at');
            $table->boolean('email_failed')->default(false)->after('email_status');
            $table->text('email_error')->nullable()->after('email_failed');
            $table->timestamp('email_sent_at')->nullable()->after('email_error');
            $table->string('pdf_path')->nullable()->after('email_sent_at');
        });
    }

    public function down(): void
    {
        Schema::table('banquet_enquiries', function (Blueprint $table) {
            $table->dropColumn([
                'consent_at',
                'email_status',
                'email_failed',
                'email_error',
                'email_sent_at',
                'pdf_path',
            ]);
        });
    }
};
