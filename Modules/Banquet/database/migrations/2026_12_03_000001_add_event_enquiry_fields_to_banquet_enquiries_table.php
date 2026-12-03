<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('banquet_enquiries', function (Blueprint $table) {
            $table->string('preferred_contact_method', 50)->nullable()->after('phone');
            $table->string('preferred_branch', 100)->nullable()->after('venue_interest');
            $table->text('catering_details')->nullable()->after('catering_option');
            $table->text('audio_visual_requirements')->nullable()->after('catering_details');
            $table->unsignedInteger('parking_vehicles')->nullable()->after('parking_required');
            $table->string('site_inspection_notes', 255)->nullable()->after('site_inspection_required');
            $table->timestamp('contact_consent_at')->nullable()->after('consent_at');
            $table->foreignId('assigned_to')->nullable()->after('admin_notes')->constrained('users')->nullOnDelete();
            $table->timestamp('first_contacted_at')->nullable()->after('assigned_to');
            $table->date('site_visit_at')->nullable()->after('first_contacted_at');
            $table->timestamp('quotation_sent_at')->nullable()->after('site_visit_at');
            $table->string('outcome', 30)->nullable()->after('quotation_sent_at');
            $table->string('docx_path', 2048)->nullable()->after('pdf_path');
            $table->timestamp('documents_generated_at')->nullable()->after('docx_path');
        });
    }

    public function down(): void
    {
        Schema::table('banquet_enquiries', function (Blueprint $table) {
            $table->dropForeign(['assigned_to']);
            $table->dropColumn([
                'preferred_contact_method',
                'preferred_branch',
                'catering_details',
                'audio_visual_requirements',
                'parking_vehicles',
                'site_inspection_notes',
                'contact_consent_at',
                'assigned_to',
                'first_contacted_at',
                'site_visit_at',
                'quotation_sent_at',
                'outcome',
                'docx_path',
                'documents_generated_at',
            ]);
        });
    }
};
