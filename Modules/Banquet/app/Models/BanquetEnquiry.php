<?php

namespace Modules\Banquet\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class BanquetEnquiry extends Model implements AuditableContract
{
    use Auditable, HasFactory;

    protected $fillable = [
        'reference',
        'name',
        'email',
        'phone',
        'preferred_contact_method',
        'company',
        'preferred_contact_method',
        'event_type',
        'event_date',
        'event_end_date',
        'guest_count',
        'start_time',
        'end_time',
        'setup_style',
        'preferred_branch',
        'catering_option',
        'catering_details',
        'audio_visual_requirements',
        'accommodation_required',
        'rooms_required',
        'arrival_date',
        'departure_date',
        'parking_required',
        'parking_vehicles',
        'site_inspection_required',
        'site_inspection_notes',
        'hear_about_us',
        'special_requirements',
        'venue_interest',
        'status',
        'submitted_at',
        'consent_at',
        'contact_consent_at',
        'email_status',
        'email_failed',
        'email_error',
        'email_sent_at',
        'pdf_path',
        'docx_path',
        'documents_generated_at',
        'admin_notes',
        'assigned_to',
        'first_contacted_at',
        'site_visit_at',
        'quotation_sent_at',
        'outcome',
        'converted_to_order_id',
    ];

    protected $casts = [
        'event_date' => 'date',
        'event_end_date' => 'date',
        'accommodation_required' => 'boolean',
        'parking_required' => 'boolean',
        'site_inspection_required' => 'boolean',
        'arrival_date' => 'date',
        'departure_date' => 'date',
        'submitted_at' => 'datetime',
        'consent_at' => 'datetime',
        'contact_consent_at' => 'datetime',
        'email_failed' => 'boolean',
        'email_sent_at' => 'datetime',
        'documents_generated_at' => 'datetime',
        'first_contacted_at' => 'datetime',
        'site_visit_at' => 'date',
        'quotation_sent_at' => 'datetime',
        'parking_vehicles' => 'integer',
        'assigned_to' => 'integer',
    ];

    public function assignedTo()
    {
        return $this->belongsTo(\App\Models\User::class, 'assigned_to');
    }

    public function convertedOrder()
    {
        return $this->belongsTo(BanquetOrder::class, 'converted_to_order_id');
    }
}
