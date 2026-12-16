<?php

namespace Modules\Banquet\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BanquetBeoShare extends Model
{
    protected $fillable = [
        'banquet_beo_revision_id',
        'department_code',
        'department_name',
        'email',
        'sent_by',
        'sent_at',
        'acknowledgement_token',
        'acknowledged_name',
        'acknowledged_at',
    ];

    protected $casts = [
        'sent_at' => 'datetime',
        'acknowledged_at' => 'datetime',
    ];

    public function revision(): BelongsTo
    {
        return $this->belongsTo(BanquetBeoRevision::class, 'banquet_beo_revision_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }

    public function isAcknowledged(): bool
    {
        return $this->acknowledged_at !== null;
    }
}
