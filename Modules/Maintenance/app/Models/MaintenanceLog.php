<?php

namespace Modules\Maintenance\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Modules\Website\Models\RoomUnit;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class MaintenanceLog extends Model implements AuditableContract
{
    use Auditable, HasFactory;

    public const STATUS_NEW = 'new';

    public const STATUS_AWAITING_QUOTATION = 'awaiting_quotation';

    public const STATUS_AWAITING_APPROVAL = 'awaiting_approval';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_ON_HOLD_MATERIALS = 'on_hold_materials';

    public const STATUS_ON_HOLD_MANAGEMENT = 'on_hold_management';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    public const URGENCY_CRITICAL = 'critical';

    public const URGENCY_URGENT = 'urgent';

    public const URGENCY_NORMAL = 'normal';

    protected $fillable = [
        'location',
        'branch',
        'department',
        'priority',
        'urgency',
        'urgency_to_set',
        'assigned_to',
        'affects_room_availability',
        'room_unit_id',
        'awaiting_quotation_since',
        'awaiting_approval_since',
        'expected_completion_date',
        'vendor',
        'quotation_reference',
        'estimated_cost',
        'quoted_cost',
        'approved_cost',
        'actual_cost',
        'prioritised_at',
        'prioritised_by',
        'import_source',
        'import_row',
        'complaint_datetime',
        'nature_of_complaint',
        'image',
        'lodged_by',
        'received_by',
        'cost_of_fixing',
        'completion_date',
        'status',
    ];

    protected $dates = [
        'complaint_datetime',
        'completion_date',
        'awaiting_quotation_since',
        'awaiting_approval_since',
        'prioritised_at',
    ];

    protected $casts = [
        'complaint_datetime' => 'datetime',
        'completion_date' => 'date',
        'awaiting_quotation_since' => 'datetime',
        'awaiting_approval_since' => 'datetime',
        'prioritised_at' => 'datetime',
        'expected_completion_date' => 'date',
        'urgency_to_set' => 'boolean',
        'affects_room_availability' => 'boolean',
        'cost_of_fixing' => 'decimal:2',
        'estimated_cost' => 'decimal:2',
        'quoted_cost' => 'decimal:2',
        'approved_cost' => 'decimal:2',
        'actual_cost' => 'decimal:2',
        'import_row' => 'integer',
    ];

    protected static function booted(): void
    {
        static::deleting(function (MaintenanceLog $log) {
            $attachments = MaintenanceLogAttachment::where('maintenance_log_id', $log->id)->get();
            foreach ($attachments as $attachment) {
                if ($attachment->path) {
                    Storage::disk('local')->delete($attachment->path);
                }
            }

            MaintenanceLogLocation::where('maintenance_log_id', $log->id)->delete();
            MaintenanceLogNote::where('maintenance_log_id', $log->id)->delete();
            MaintenanceLogAttachment::where('maintenance_log_id', $log->id)->delete();
            MaintenanceLogEvent::where('maintenance_log_id', $log->id)->delete();
        });
    }

    public const DEPARTMENTS = [
        'IT' => 'IT (Information Technology)',
        'Maintenance' => 'Maintenance (Facilities)',
        'Housekeeping' => 'Housekeeping',
        'Electrical' => 'Electrical',
        'Plumbing' => 'Plumbing',
        'HVAC' => 'HVAC',
        'Security' => 'Security',
        'Other' => 'Other',
    ];

    public const PRIORITIES = [
        'low' => 'Low',
        'medium' => 'Medium',
        'high' => 'High',
        'critical' => 'Critical',
    ];

    public const URGENCIES = [
        self::URGENCY_CRITICAL => 'Critical',
        self::URGENCY_URGENT => 'Urgent',
        self::URGENCY_NORMAL => 'Normal',
    ];

    public const STATUSES = [
        self::STATUS_NEW => 'New',
        self::STATUS_AWAITING_QUOTATION => 'Awaiting quotation',
        self::STATUS_AWAITING_APPROVAL => 'Awaiting approval',
        self::STATUS_APPROVED => 'Approved',
        self::STATUS_IN_PROGRESS => 'In progress',
        self::STATUS_ON_HOLD_MATERIALS => 'On hold (materials or vendor)',
        self::STATUS_ON_HOLD_MANAGEMENT => 'On hold (management decision)',
        self::STATUS_COMPLETED => 'Completed',
        self::STATUS_CANCELLED => 'Cancelled',
    ];

    public const PENDING_STATUSES = [
        self::STATUS_NEW,
        self::STATUS_AWAITING_QUOTATION,
        self::STATUS_AWAITING_APPROVAL,
        self::STATUS_APPROVED,
        self::STATUS_IN_PROGRESS,
        self::STATUS_ON_HOLD_MATERIALS,
        self::STATUS_ON_HOLD_MANAGEMENT,
    ];

    public static function urgencyDefinitions(): array
    {
        return [
            self::URGENCY_CRITICAL => (string) (setting('maintenance_urgency_critical_definition') ?: 'Must be dealt with immediately.'),
            self::URGENCY_URGENT => (string) (setting('maintenance_urgency_urgent_definition') ?: 'Needs a timeline (expected completion date).'),
            self::URGENCY_NORMAL => (string) (setting('maintenance_urgency_normal_definition') ?: 'To be prioritised.'),
        ];
    }

    public function getImageUrlAttribute(): ?string
    {
        if (! $this->image) {
            return null;
        }

        return str_starts_with($this->image, 'http')
            ? $this->image
            : Storage::url($this->image);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function roomUnit(): BelongsTo
    {
        return $this->belongsTo(RoomUnit::class, 'room_unit_id');
    }

    public function jobLocations(): HasMany
    {
        return $this->hasMany(MaintenanceLogLocation::class);
    }

    public function notes(): HasMany
    {
        return $this->hasMany(MaintenanceLogNote::class)->latest();
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(MaintenanceLogAttachment::class)->latest();
    }

    public function events(): HasMany
    {
        return $this->hasMany(MaintenanceLogEvent::class)->latest();
    }

    public function scopeByDepartment($query, $department)
    {
        return $query->where('department', $department);
    }

    public function scopeByStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    public function scopeByUrgency($query, $urgency)
    {
        return $query->where('urgency', $urgency);
    }

    public function scopeByBranch($query, $branch)
    {
        return $query->where('branch', $branch);
    }

    public function scopeByDateRange($query, $from, $to)
    {
        return $query->whereBetween('complaint_datetime', [$from, $to]);
    }

    public function scopeOpen($query)
    {
        return $query->whereNotIn('status', [self::STATUS_COMPLETED, self::STATUS_CANCELLED]);
    }

    public function scopePending($query)
    {
        return $query->whereNotIn('status', [self::STATUS_COMPLETED, self::STATUS_CANCELLED]);
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', self::STATUS_COMPLETED);
    }

    public function scopeCancelled($query)
    {
        return $query->where('status', self::STATUS_CANCELLED);
    }

    public function scopeOverdue($query)
    {
        return $query->pending()
            ->whereNotNull('expected_completion_date')
            ->whereDate('expected_completion_date', '<', today());
    }

    public function scopeToPrioritise($query)
    {
        return $query->pending()
            ->where('urgency', self::URGENCY_NORMAL)
            ->whereNull('expected_completion_date');
    }

    public function scopeCriticalRoomIssues($query)
    {
        return $query->pending()
            ->where('urgency', self::URGENCY_CRITICAL)
            ->where('affects_room_availability', true)
            ->whereNotNull('room_unit_id');
    }

    public function isPending(): bool
    {
        return ! in_array($this->status, [self::STATUS_COMPLETED, self::STATUS_CANCELLED], true);
    }

    public function urgencyLabel(): string
    {
        if (! $this->urgency) {
            return 'Urgency to be set';
        }

        return self::URGENCIES[$this->urgency] ?? ucfirst((string) $this->urgency);
    }

    public function urgencyDefinition(): ?string
    {
        if (! $this->urgency) {
            return null;
        }

        return self::urgencyDefinitions()[$this->urgency] ?? null;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst(str_replace('_', ' ', (string) $this->status));
    }

    public function isOverdue(): bool
    {
        return $this->isPending()
            && $this->expected_completion_date
            && $this->expected_completion_date->lt(today());
    }

    public function daysOverdue(): int
    {
        if (! $this->isOverdue()) {
            return 0;
        }

        return (int) $this->expected_completion_date->startOfDay()->diffInDays(today());
    }

    public function daysWaiting(): int
    {
        $start = $this->complaint_datetime ?: $this->created_at;
        if (! $start) {
            return 0;
        }

        $end = $this->status === self::STATUS_COMPLETED && $this->completion_date
            ? $this->completion_date
            : today();

        return max(0, (int) $start->startOfDay()->diffInDays($end->startOfDay(), false));
    }

    public function awaitingQuotationDays(): ?int
    {
        if ($this->status !== self::STATUS_AWAITING_QUOTATION || ! $this->awaiting_quotation_since) {
            return null;
        }

        return max(0, (int) $this->awaiting_quotation_since->diffInDays(now(), false));
    }

    public function awaitingApprovalDays(): ?int
    {
        if ($this->status !== self::STATUS_AWAITING_APPROVAL || ! $this->awaiting_approval_since) {
            return null;
        }

        return max(0, (int) $this->awaiting_approval_since->diffInDays(now(), false));
    }

    /**
     * Cost implication = approved cost if present, otherwise quoted, otherwise estimated.
     *
     * @return array{amount: float|null, label: string|null}
     */
    public function costImplication(): array
    {
        $candidates = [
            ['amount' => $this->approved_cost, 'label' => 'Approved cost'],
            ['amount' => $this->quoted_cost, 'label' => 'Quoted cost'],
            ['amount' => $this->estimated_cost, 'label' => 'Estimated cost'],
        ];

        foreach ($candidates as $candidate) {
            $amount = $candidate['amount'];
            if ($amount !== null && $amount !== '') {
                return ['amount' => (float) $amount, 'label' => $candidate['label']];
            }
        }

        if ($this->actual_cost !== null && $this->actual_cost !== '') {
            return ['amount' => (float) $this->actual_cost, 'label' => 'Actual cost'];
        }

        return ['amount' => null, 'label' => null];
    }

    public function completedLocationsCount(): int
    {
        return $this->jobLocations->where('status', self::STATUS_COMPLETED)->count();
    }

    public function remainingLocations()
    {
        return $this->jobLocations
            ->where('status', '!=', self::STATUS_COMPLETED)
            ->values();
    }

    public function multiLocationProgressLabel(): ?string
    {
        $total = $this->jobLocations->count();
        if ($total <= 1) {
            return null;
        }

        return $this->completedLocationsCount().' of '.$total.' locations done';
    }

    public function locationDisplay(): string
    {
        $names = $this->relationLoaded('jobLocations')
            ? $this->jobLocations->map(fn ($item) => $item->location?->name)->filter()->unique()->values()
            : collect();

        return $names->isNotEmpty() ? $names->implode(', ') : (string) $this->location;
    }

    public function isCriticalRoomIssue(): bool
    {
        return $this->isPending()
            && $this->urgency === self::URGENCY_CRITICAL
            && $this->affects_room_availability
            && $this->room_unit_id !== null;
    }
}
