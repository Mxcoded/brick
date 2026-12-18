<?php

namespace Modules\Maintenance\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaintenanceLogLocation extends Model
{
    protected $fillable = [
        'maintenance_log_id',
        'maintenance_location_id',
        'status',
        'notes',
        'completed_date',
    ];

    protected $casts = [
        'completed_date' => 'date',
    ];

    public function maintenanceLog(): BelongsTo
    {
        return $this->belongsTo(MaintenanceLog::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(MaintenanceLocation::class, 'maintenance_location_id');
    }

    public function isCompleted(): bool
    {
        return $this->status === MaintenanceLog::STATUS_COMPLETED;
    }
}
