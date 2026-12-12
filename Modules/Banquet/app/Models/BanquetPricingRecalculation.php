<?php

namespace Modules\Banquet\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BanquetPricingRecalculation extends Model
{
    protected $fillable = [
        'banquet_order_id', 'recalculated_by', 'old_values', 'new_values', 'reason',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(BanquetOrder::class, 'banquet_order_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recalculated_by');
    }
}
