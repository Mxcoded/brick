<?php

namespace Modules\Banquet\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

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

    /**
     * Resolve the revision's shares without forcing a database query when eager loaded.
     */
    private function resolvedShares(): Collection
    {
        return $this->relationLoaded('shares')
            ? $this->getRelation('shares')
            : $this->shares()->get();
    }

    public function sharesCount(): int
    {
        return $this->resolvedShares()->count();
    }

    public function acknowledgedSharesCount(): int
    {
        return $this->resolvedShares()->whereNotNull('acknowledged_at')->count();
    }

    /**
     * @return string not_shared|pending|partially_acknowledged|acknowledged
     */
    public function acknowledgementStatus(): string
    {
        $shares = $this->resolvedShares();

        if ($shares->isEmpty()) {
            return 'not_shared';
        }

        $acknowledged = $shares->whereNotNull('acknowledged_at')->count();

        if ($acknowledged === 0) {
            return 'pending';
        }

        return $acknowledged === $shares->count() ? 'acknowledged' : 'partially_acknowledged';
    }

    public function isFullyAcknowledged(): bool
    {
        return $this->acknowledgementStatus() === 'acknowledged';
    }

    public function acknowledgementStatusLabel(): string
    {
        return match ($this->acknowledgementStatus()) {
            'not_shared' => 'Not shared',
            'pending' => 'Pending acknowledgement',
            'partially_acknowledged' => 'Partially acknowledged',
            'acknowledged' => 'Fully acknowledged',
            default => 'Unknown',
        };
    }
}
