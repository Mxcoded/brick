<?php

namespace Modules\Banquet\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BanquetBeoRevision extends Model
{
    protected $fillable = [
        'banquet_order_id',
        'revision_no',
        'status',
        'snapshot_hash',
        'snapshot',
        'change_summary',
        'generated_by',
        'generated_at',
        'pdf_path',
        'docx_path',
        'superseded_at',
        'superseded_by',
    ];

    protected $casts = [
        'snapshot' => 'array',
        'generated_at' => 'datetime',
        'superseded_at' => 'datetime',
        'revision_no' => 'integer',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(BanquetOrder::class, 'banquet_order_id');
    }

    public function generator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    public function superseder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'superseded_by');
    }

    public function shares(): HasMany
    {
        return $this->hasMany(BanquetBeoShare::class);
    }
}
