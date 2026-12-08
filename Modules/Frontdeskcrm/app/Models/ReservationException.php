<?php

namespace Modules\Frontdeskcrm\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Modules\Website\Models\Booking;

class ReservationException extends Model
{
    protected $fillable = [
        'subject_type',
        'subject_id',
        'booking_id',
        'registration_id',
        'exception_type',
        'original_charge',
        'approved_charge',
        'reason',
        'approved_by',
        'approved_at',
        'metadata',
    ];

    protected $casts = [
        'original_charge' => 'decimal:2',
        'approved_charge' => 'decimal:2',
        'approved_at' => 'datetime',
        'metadata' => 'array',
    ];

    protected static function booted(): void
    {
        static::updating(fn () => false);
        static::deleting(fn () => false);
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
