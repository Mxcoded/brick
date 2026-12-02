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
        'company',
        'event_type',
        'event_date',
        'guest_count',
        'start_time',
        'end_time',
        'setup_style',
        'catering_option',
        'accommodation_required',
        'rooms_required',
        'arrival_date',
        'departure_date',
        'parking_required',
        'site_inspection_required',
        'hear_about_us',
        'special_requirements',
        'venue_interest',
        'status',
        'submitted_at',
        'consent_at',
        'email_status',
        'email_failed',
        'email_error',
        'email_sent_at',
        'pdf_path',
        'admin_notes',
        'converted_to_order_id',
    ];

    protected $casts = [
        'event_date' => 'date',
        'accommodation_required' => 'boolean',
        'parking_required' => 'boolean',
        'site_inspection_required' => 'boolean',
        'arrival_date' => 'date',
        'departure_date' => 'date',
        'submitted_at' => 'datetime',
        'consent_at' => 'datetime',
        'email_failed' => 'boolean',
        'email_sent_at' => 'datetime',
    ];

    public function convertedOrder()
    {
        return $this->belongsTo(BanquetOrder::class, 'converted_to_order_id');
    }
}
