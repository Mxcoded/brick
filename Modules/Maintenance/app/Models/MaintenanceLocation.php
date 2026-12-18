<?php

namespace Modules\Maintenance\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MaintenanceLocation extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'branch',
        'name',
        'code',
        'type',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public static function branchOptions(): array
    {
        return [
            'primary' => (string) (setting('branch_primary_name') ?: 'Primary Branch'),
            'secondary' => (string) (setting('branch_secondary_name') ?: 'Secondary Branch'),
        ];
    }

    public static function branchLabel(?string $branch): string
    {
        return self::branchOptions()[$branch] ?? ucfirst((string) $branch ?: 'Primary Branch');
    }

    public function jobLocations(): HasMany
    {
        return $this->hasMany(MaintenanceLogLocation::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeForBranch($query, ?string $branch)
    {
        return $branch ? $query->where('branch', $branch) : $query;
    }
}
