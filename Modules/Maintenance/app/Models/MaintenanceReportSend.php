<?php

namespace Modules\Maintenance\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaintenanceReportSend extends Model
{
    protected $fillable = [
        'generated_by',
        'trigger',
        'filters',
        'recipients',
        'subject',
        'pdf_path',
        'xlsx_path',
        'status',
        'error',
        'sent_at',
    ];

    protected $casts = [
        'filters' => 'array',
        'recipients' => 'array',
        'sent_at' => 'datetime',
    ];

    public function generator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }
}
