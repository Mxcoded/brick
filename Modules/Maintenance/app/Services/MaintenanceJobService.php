<?php

namespace Modules\Maintenance\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Maintenance\Models\MaintenanceLocation;
use Modules\Maintenance\Models\MaintenanceLog;
use Modules\Maintenance\Models\MaintenanceLogAttachment;
use Modules\Maintenance\Models\MaintenanceLogEvent;
use Modules\Maintenance\Models\MaintenanceLogLocation;
use Modules\Maintenance\Models\MaintenanceLogNote;

class MaintenanceJobService
{
    public function __construct(private CriticalMaintenanceNotifier $criticalNotifier) {}

    public function create(array $data, ?User $user = null): MaintenanceLog
    {
        return DB::transaction(function () use ($data, $user) {
            $urgency = $this->nullableString($data['urgency'] ?? null);
            if ($urgency === null || ! array_key_exists($urgency, MaintenanceLog::URGENCIES)) {
                throw ValidationException::withMessages(['urgency' => 'Urgency is required.']);
            }

            $assignedTo = $this->nullableInt($data['assigned_to'] ?? null);
            $expectedDate = $this->nullableString($data['expected_completion_date'] ?? null);
            $this->assertUrgencyRules($urgency, $assignedTo, $expectedDate);

            $status = $this->nullableString($data['status'] ?? null) ?: MaintenanceLog::STATUS_NEW;
            $this->assertStatus($status);

            $locationIds = $this->locationIds($data, true);
            $locations = $this->resolveLocations($locationIds, (string) ($data['branch'] ?? 'primary'));

            $log = MaintenanceLog::create([
                'location' => $this->legacyLocation($data['location'] ?? null, $locations),
                'branch' => (string) ($data['branch'] ?? 'primary'),
                'department' => (string) ($data['department'] ?? 'Maintenance'),
                'priority' => (string) ($data['priority'] ?? 'medium'),
                'urgency' => $urgency,
                'urgency_to_set' => false,
                'assigned_to' => $assignedTo,
                'affects_room_availability' => (bool) ($data['affects_room_availability'] ?? false),
                'room_unit_id' => $this->nullableInt($data['room_unit_id'] ?? null),
                'expected_completion_date' => $expectedDate,
                'complaint_datetime' => $data['complaint_datetime'] ?? now(),
                'nature_of_complaint' => (string) ($data['nature_of_complaint'] ?? ''),
                'image' => $data['image'] ?? null,
                'lodged_by' => (string) ($data['lodged_by'] ?? ($user?->name ?? '')),
                'received_by' => $data['received_by'] ?? ($user?->name ?? null),
                'cost_of_fixing' => $this->nullableDecimal($data['actual_cost'] ?? $data['cost_of_fixing'] ?? null),
                'vendor' => $this->nullableString($data['vendor'] ?? null),
                'quotation_reference' => $this->nullableString($data['quotation_reference'] ?? null),
                'estimated_cost' => $this->nullableDecimal($data['estimated_cost'] ?? null),
                'quoted_cost' => $this->nullableDecimal($data['quoted_cost'] ?? null),
                'approved_cost' => $this->nullableDecimal($data['approved_cost'] ?? null),
                'actual_cost' => $this->nullableDecimal($data['actual_cost'] ?? $data['cost_of_fixing'] ?? null),
                'completion_date' => $data['completion_date'] ?? null,
                'status' => $status,
            ]);

            $this->syncLocations($log, $locations, $data, false);

            if ($status === MaintenanceLog::STATUS_AWAITING_QUOTATION) {
                $log->update(['awaiting_quotation_since' => now()]);
            } elseif ($status === MaintenanceLog::STATUS_AWAITING_APPROVAL) {
                $log->update(['awaiting_approval_since' => now()]);
            }

            $this->logEvent($log, 'urgency_changed', null, $urgency, $data['urgency_reason'] ?? 'Initial urgency set', null, $user);

            if ($urgency === MaintenanceLog::URGENCY_NORMAL && $expectedDate !== null) {
                $log->update(['prioritised_at' => now(), 'prioritised_by' => $user?->id]);
                $this->logEvent($log, 'prioritised', null, $expectedDate, $data['prioritisation_reason'] ?? null, null, $user);
            }

            if ($status === MaintenanceLog::STATUS_COMPLETED && ! $log->completion_date) {
                $log->update(['completion_date' => today()->toDateString()]);
            }

            $log = $log->fresh();
            if ($urgency === MaintenanceLog::URGENCY_CRITICAL) {
                $this->criticalNotifier->notify($log, $user);
            }

            return $log->fresh(['assignee', 'jobLocations.location', 'notes', 'attachments', 'events']);
        });
    }

    public function update(MaintenanceLog $log, array $data, ?User $user = null): MaintenanceLog
    {
        return DB::transaction(function () use ($log, $data, $user) {
            $log->loadMissing(['jobLocations']);

            $oldUrgency = $log->urgency;
            $oldStatus = $log->status;
            $oldExpected = $log->expected_completion_date?->toDateString();

            $urgency = array_key_exists('urgency', $data)
                ? $this->nullableString($data['urgency'])
                : $oldUrgency;
            if ($urgency === null || ! array_key_exists($urgency, MaintenanceLog::URGENCIES)) {
                throw ValidationException::withMessages(['urgency' => 'Urgency is required.']);
            }

            $assignedTo = array_key_exists('assigned_to', $data)
                ? $this->nullableInt($data['assigned_to'])
                : $log->assigned_to;
            $expectedDate = array_key_exists('expected_completion_date', $data)
                ? $this->nullableString($data['expected_completion_date'])
                : $oldExpected;
            $this->assertUrgencyRules($urgency, $assignedTo, $expectedDate);

            $status = array_key_exists('status', $data)
                ? ($this->nullableString($data['status']) ?: MaintenanceLog::STATUS_NEW)
                : $oldStatus;
            $this->assertStatus($status);

            $attributes = [
                'branch' => $data['branch'] ?? $log->branch,
                'department' => $data['department'] ?? $log->department,
                'priority' => $data['priority'] ?? $log->priority,
                'urgency' => $urgency,
                'urgency_to_set' => false,
                'assigned_to' => $assignedTo,
                'affects_room_availability' => array_key_exists('affects_room_availability', $data)
                    ? (bool) $data['affects_room_availability']
                    : $log->affects_room_availability,
                'room_unit_id' => array_key_exists('room_unit_id', $data)
                    ? $this->nullableInt($data['room_unit_id'])
                    : $log->room_unit_id,
                'expected_completion_date' => $expectedDate,
                'complaint_datetime' => $data['complaint_datetime'] ?? $log->complaint_datetime,
                'nature_of_complaint' => $data['nature_of_complaint'] ?? $log->nature_of_complaint,
                'lodged_by' => $data['lodged_by'] ?? $log->lodged_by,
                'received_by' => $data['received_by'] ?? $log->received_by,
                'vendor' => array_key_exists('vendor', $data) ? $this->nullableString($data['vendor']) : $log->vendor,
                'quotation_reference' => array_key_exists('quotation_reference', $data)
                    ? $this->nullableString($data['quotation_reference'])
                    : $log->quotation_reference,
                'estimated_cost' => array_key_exists('estimated_cost', $data)
                    ? $this->nullableDecimal($data['estimated_cost'])
                    : $log->estimated_cost,
                'quoted_cost' => array_key_exists('quoted_cost', $data)
                    ? $this->nullableDecimal($data['quoted_cost'])
                    : $log->quoted_cost,
                'approved_cost' => array_key_exists('approved_cost', $data)
                    ? $this->nullableDecimal($data['approved_cost'])
                    : $log->approved_cost,
                'actual_cost' => array_key_exists('actual_cost', $data)
                    ? $this->nullableDecimal($data['actual_cost'])
                    : $log->actual_cost,
                'status' => $status,
            ];

            if (array_key_exists('actual_cost', $data)) {
                $attributes['cost_of_fixing'] = $this->nullableDecimal($data['actual_cost']);
            }

            if (array_key_exists('completion_date', $data)) {
                $attributes['completion_date'] = $data['completion_date'] ?: null;
            }

            $attributes = array_merge($attributes, $this->statusTransitionAttributes($log, $status, $data));

            $locations = null;
            if (array_key_exists('location_ids', $data)) {
                $locationIds = $this->locationIds($data, true);
                $locations = $this->resolveLocations($locationIds, (string) $attributes['branch']);
                $attributes['location'] = $this->legacyLocation($data['location'] ?? null, $locations);
            }

            $urgencyChanged = $urgency !== $oldUrgency;
            if ($urgencyChanged && $oldUrgency !== null && trim((string) ($data['urgency_reason'] ?? '')) === '') {
                throw ValidationException::withMessages([
                    'urgency_reason' => 'A reason is required when changing urgency.',
                ]);
            }

            $log->update($attributes);

            if ($locations !== null) {
                $this->syncLocations($log, $locations, $data, true);
            }

            if ($urgencyChanged) {
                $reason = trim((string) ($data['urgency_reason'] ?? '')) ?: 'Urgency set during triage';
                $this->logEvent($log, 'urgency_changed', $oldUrgency, $urgency, $reason, null, $user);
            }

            if ($urgency === MaintenanceLog::URGENCY_NORMAL && $oldExpected === null && $expectedDate !== null) {
                $log->update(['prioritised_at' => now(), 'prioritised_by' => $user?->id]);
                $this->logEvent(
                    $log,
                    'prioritised',
                    null,
                    $expectedDate,
                    $data['prioritisation_reason'] ?? $data['urgency_reason'] ?? null,
                    ['expected_completion_date' => $expectedDate],
                    $user
                );
            }

            if ($status !== $oldStatus) {
                $this->logEvent(
                    $log,
                    'status_changed',
                    $oldStatus,
                    $status,
                    $data['status_reason'] ?? null,
                    null,
                    $user
                );
            }

            if ($urgency === MaintenanceLog::URGENCY_CRITICAL && $oldUrgency !== MaintenanceLog::URGENCY_CRITICAL) {
                $this->criticalNotifier->notify($log->fresh(), $user);
            }

            return $log->fresh(['assignee', 'jobLocations.location', 'notes', 'attachments', 'events']);
        });
    }

    public function changeStatus(MaintenanceLog $log, string $status, ?User $user = null): MaintenanceLog
    {
        $this->assertStatus($status);

        if ($log->status === $status) {
            return $log;
        }

        return DB::transaction(function () use ($log, $status, $user) {
            $this->assertUrgencyRules($log->urgency, $log->assigned_to, $log->expected_completion_date?->toDateString());

            $oldStatus = $log->status;
            $attributes = array_merge(
                ['status' => $status],
                $this->statusTransitionAttributes($log, $status, [])
            );

            $log->update($attributes);
            $this->logEvent($log, 'status_changed', $oldStatus, $status, null, null, $user);

            return $log->fresh(['assignee', 'jobLocations.location', 'notes', 'attachments', 'events']);
        });
    }

    public function addNote(MaintenanceLog $log, string $body, ?User $user = null): MaintenanceLogNote
    {
        return $log->notes()->create([
            'user_id' => $user?->id,
            'body' => $body,
        ]);
    }

    public function storeAttachment(MaintenanceLog $log, UploadedFile $file, string $type, ?User $user = null): MaintenanceLogAttachment
    {
        $allowedTypes = ['before', 'after', 'document', 'quotation'];
        if (! in_array($type, $allowedTypes, true)) {
            $type = 'document';
        }

        $path = $file->store('maintenance/'.$log->id.'/attachments', 'local');

        return $log->attachments()->create([
            'uploaded_by' => $user?->id,
            'type' => $type,
            'original_name' => $file->getClientOriginalName(),
            'path' => $path,
            'mime_type' => $file->getClientMimeType(),
            'size' => $file->getSize(),
        ]);
    }

    public function deleteAttachment(MaintenanceLogAttachment $attachment): void
    {
        if ($attachment->path) {
            Storage::disk('local')->delete($attachment->path);
        }

        $attachment->delete();
    }

    public function logEvent(
        MaintenanceLog $log,
        string $type,
        ?string $from,
        ?string $to,
        ?string $reason = null,
        ?array $metadata = null,
        ?User $user = null
    ): MaintenanceLogEvent {
        return $log->events()->create([
            'user_id' => $user?->id,
            'type' => $type,
            'from_value' => $from,
            'to_value' => $to,
            'reason' => $reason,
            'metadata' => $metadata,
        ]);
    }

    private function assertUrgencyRules(?string $urgency, ?int $assignedTo, ?string $expectedDate): void
    {
        if ($urgency === MaintenanceLog::URGENCY_CRITICAL && ! $assignedTo) {
            throw ValidationException::withMessages([
                'assigned_to' => 'Critical jobs cannot stay unassigned. Assign a staff member.',
            ]);
        }

        if ($urgency === MaintenanceLog::URGENCY_URGENT && (! $expectedDate || trim($expectedDate) === '')) {
            throw ValidationException::withMessages([
                'expected_completion_date' => 'Urgent jobs require an expected completion date.',
            ]);
        }
    }

    private function assertStatus(string $status): void
    {
        if (! array_key_exists($status, MaintenanceLog::STATUSES)) {
            throw ValidationException::withMessages(['status' => 'Invalid maintenance status.']);
        }
    }

    private function statusTransitionAttributes(MaintenanceLog $log, string $newStatus, array $data): array
    {
        $attributes = [];

        if ($newStatus === MaintenanceLog::STATUS_AWAITING_QUOTATION) {
            if ($log->status !== MaintenanceLog::STATUS_AWAITING_QUOTATION || ! $log->awaiting_quotation_since) {
                $attributes['awaiting_quotation_since'] = now();
            }
        } elseif ($log->status === MaintenanceLog::STATUS_AWAITING_QUOTATION) {
            $attributes['awaiting_quotation_since'] = null;
        }

        if ($newStatus === MaintenanceLog::STATUS_AWAITING_APPROVAL) {
            if ($log->status !== MaintenanceLog::STATUS_AWAITING_APPROVAL || ! $log->awaiting_approval_since) {
                $attributes['awaiting_approval_since'] = now();
            }
        } elseif ($log->status === MaintenanceLog::STATUS_AWAITING_APPROVAL) {
            $attributes['awaiting_approval_since'] = null;
        }

        if ($newStatus === MaintenanceLog::STATUS_COMPLETED) {
            if (! array_key_exists('completion_date', $data) || ! $data['completion_date']) {
                $attributes['completion_date'] = $log->completion_date?->toDateString() ?: today()->toDateString();
            }
        } elseif ($log->status === MaintenanceLog::STATUS_COMPLETED && ! array_key_exists('completion_date', $data)) {
            $attributes['completion_date'] = null;
        }

        return $attributes;
    }

    /**
     * @return array<int, int>
     */
    private function locationIds(array $data, bool $required): array
    {
        $ids = array_values(array_unique(array_filter(array_map(
            fn ($id) => is_numeric($id) ? (int) $id : null,
            (array) ($data['location_ids'] ?? [])
        ))));

        if ($required && $ids === []) {
            throw ValidationException::withMessages(['location_ids' => 'Select at least one location for the job.']);
        }

        return $ids;
    }

    private function resolveLocations(array $ids, string $branch)
    {
        $locations = MaintenanceLocation::query()->whereIn('id', $ids)->get();
        if ($locations->count() !== count($ids)) {
            throw ValidationException::withMessages(['location_ids' => 'One or more selected locations no longer exist.']);
        }

        if ($locations->contains(fn (MaintenanceLocation $location) => $location->branch !== $branch)) {
            throw ValidationException::withMessages(['location_ids' => 'All selected locations must belong to the job branch.']);
        }

        return $locations;
    }

    private function syncLocations(MaintenanceLog $log, $locations, array $data, bool $removeMissing): void
    {
        $existing = $log->jobLocations()->get()->keyBy('maintenance_location_id');
        $selectedIds = $locations->pluck('id')->all();

        if ($removeMissing) {
            $log->jobLocations()->whereNotIn('maintenance_location_id', $selectedIds)->delete();
        }

        foreach ($locations as $location) {
            $current = $existing->get($location->id);
            $status = $data['location_statuses'][$location->id]
                ?? $data['location_statuses'][(string) $location->id]
                ?? $current?->status
                ?? MaintenanceLog::STATUS_NEW;
            $status = $this->nullableString($status) ?: MaintenanceLog::STATUS_NEW;
            $this->assertStatus($status);

            $completedDate = $data['location_completed_dates'][$location->id]
                ?? $data['location_completed_dates'][(string) $location->id]
                ?? $current?->completed_date?->toDateString();
            if ($status === MaintenanceLog::STATUS_COMPLETED && ! $completedDate) {
                $completedDate = today()->toDateString();
            }
            if ($status !== MaintenanceLog::STATUS_COMPLETED) {
                $completedDate = null;
            }

            MaintenanceLogLocation::updateOrCreate(
                [
                    'maintenance_log_id' => $log->id,
                    'maintenance_location_id' => $location->id,
                ],
                [
                    'status' => $status,
                    'notes' => $data['location_notes'][$location->id]
                        ?? $data['location_notes'][(string) $location->id]
                        ?? $current?->notes,
                    'completed_date' => $completedDate,
                ]
            );
        }
    }

    private function legacyLocation(mixed $provided, $locations): string
    {
        $names = $locations->pluck('name')->unique()->values();
        $computed = $names->isNotEmpty() ? $names->implode(', ') : trim((string) $provided);

        return Str::limit($computed, 97, '...');
    }

    private function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function nullableInt(mixed $value): ?int
    {
        return is_numeric($value) ? (int) $value : null;
    }

    private function nullableDecimal(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return is_numeric($value) ? number_format((float) $value, 2, '.', '') : null;
    }
}
