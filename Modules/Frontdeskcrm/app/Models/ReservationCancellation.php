<?php

namespace Modules\Frontdeskcrm\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Modules\Website\Models\Booking;

class ReservationCancellation extends Model
{
    protected $fillable = [
        'cancellable_type',
        'cancellable_id',
        'booking_id',
        'registration_id',
        'cancelled_at',
        'timezone',
        'recorded_by',
        'channel',
        'reason_type',
        'reason',
        'cancellation_type',
        'charge_rule',
        'charge_type',
        'charge_amount',
        'is_exception',
        'exception_reason',
        'approved_by',
        'approved_at',
        'metadata',
    ];

    protected $casts = [
        'cancelled_at' => 'datetime',
        'approved_at' => 'datetime',
        'charge_amount' => 'decimal:2',
        'is_exception' => 'boolean',
        'metadata' => 'array',
    ];

    protected static function booted(): void
    {
        static::updating(fn () => false);
        static::deleting(fn () => false);
    }

    public function cancellable(): MorphTo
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

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
