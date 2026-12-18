@extends('layouts.master')

@section('page-content')
    @php
        $cost = $maintenanceLog->costImplication();
        $urgencyColors = ['critical' => 'bg-danger', 'urgent' => 'bg-warning text-dark', 'normal' => 'bg-primary'];
        $urgencyClass = $maintenanceLog->urgency ? ($urgencyColors[$maintenanceLog->urgency] ?? 'bg-secondary') : 'bg-secondary';
        $attachmentLabels = ['before' => 'Before photos', 'after' => 'After photos', 'document' => 'Documents', 'quotation' => 'Quotation attachments'];
        $eventLabels = ['urgency_changed' => 'Urgency changed', 'prioritised' => 'Prioritised with expected date', 'status_changed' => 'Status changed'];
    @endphp

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h2 class="fw-bold mb-1"><i class="fas fa-clipboard-list me-2" style="color: var(--luxury-gold);"></i>Maintenance Job #{{ $maintenanceLog->id }}</h2>
            <p class="text-muted mb-0">{{ $maintenanceLog->nature_of_complaint }}</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('maintenance.index') }}" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i> Back</a>
            <a href="{{ route('maintenance.edit', $maintenanceLog->id) }}" class="btn btn-outline-primary"><i class="fas fa-edit me-1"></i> Edit Job</a>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif
    @if ($sessionError = session('error'))
        <div class="alert alert-danger">{{ $sessionError }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    @if ($maintenanceLog->isCriticalRoomIssue())
        <div class="alert alert-danger border-danger">
            <strong><i class="fas fa-exclamation-triangle me-1"></i>Critical room availability warning:</strong>
            This Critical job affects room/unit <strong>{{ $maintenanceLog->roomUnit?->room_number ?? '#'.$maintenanceLog->room_unit_id }}</strong>.
            Reservations are not changed automatically. Front desk should review availability and mark the room out of service/out of order if needed.
        </div>
    @endif

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white fw-semibold">Job Details</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="text-muted small text-uppercase">Pending maintenance job</div>
                            <div class="fw-semibold">{{ $maintenanceLog->nature_of_complaint }}</div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-muted small text-uppercase">Branch</div>
                            <div class="fw-semibold">{{ \Modules\Maintenance\Models\MaintenanceLocation::branchLabel($maintenanceLog->branch) }}</div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-muted small text-uppercase">Department</div>
                            <div><span class="badge bg-dark">{{ $maintenanceLog->department }}</span></div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-muted small text-uppercase">Urgency</div>
                            <span class="badge {{ $urgencyClass }}">{{ $maintenanceLog->urgencyLabel() }}</span>
                            @if ($maintenanceLog->urgencyDefinition())<div class="small text-muted mt-1">{{ $maintenanceLog->urgencyDefinition() }}</div>@endif
                        </div>
                        <div class="col-md-3">
                            <div class="text-muted small text-uppercase">Status</div>
                            <span class="badge bg-secondary">{{ $maintenanceLog->statusLabel() }}</span>
                            @if ($maintenanceLog->awaitingQuotationDays() !== null)
                                <div class="small text-muted mt-1">{{ $maintenanceLog->awaitingQuotationDays() }} days awaiting quotation</div>
                            @elseif ($maintenanceLog->awaitingApprovalDays() !== null)
                                <div class="small text-muted mt-1">{{ $maintenanceLog->awaitingApprovalDays() }} days awaiting approval</div>
                            @endif
                        </div>
                        <div class="col-md-3">
                            <div class="text-muted small text-uppercase">Assigned to</div>
                            <div class="fw-semibold">{{ $maintenanceLog->assignee?->name ?? 'Unassigned' }}</div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-muted small text-uppercase">Reported</div>
                            <div>{{ $maintenanceLog->complaint_datetime?->format('d M Y H:i') }}</div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-muted small text-uppercase">Expected completion</div>
                            <div>
                                {{ $maintenanceLog->expected_completion_date?->format('d M Y') ?? '—' }}
                                @if ($maintenanceLog->isOverdue())
                                    <span class="badge bg-danger ms-1">{{ $maintenanceLog->daysOverdue() }} days overdue</span>
                                @endif
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-muted small text-uppercase">Completed</div>
                            <div>{{ $maintenanceLog->completion_date?->format('d M Y') ?? '—' }}</div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-muted small text-uppercase">Days waiting</div>
                            <div>{{ $maintenanceLog->daysWaiting() }}</div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-muted small text-uppercase">Lodged / received by</div>
                            <div>{{ $maintenanceLog->lodged_by }} / {{ $maintenanceLog->received_by ?? '—' }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted small text-uppercase">Locations</div>
                            @forelse ($maintenanceLog->jobLocations as $jobLocation)
                                <div class="d-flex justify-content-between border-bottom py-1 small">
                                    <span>
                                        <strong>{{ $jobLocation->location?->name ?? 'Unknown' }}</strong>
                                        @if ($jobLocation->notes)<span class="text-muted"> — {{ $jobLocation->notes }}</span>@endif
                                    </span>
                                    <span>
                                        {{ \Modules\Maintenance\Models\MaintenanceLog::STATUSES[$jobLocation->status] ?? $jobLocation->status }}
                                        @if ($jobLocation->completed_date)<span class="text-muted"> ({{ $jobLocation->completed_date->format('d M Y') }})</span>@endif
                                    </span>
                                </div>
                            @empty
                                <div class="small text-muted">{{ $maintenanceLog->location }}</div>
                            @endforelse
                            @if ($maintenanceLog->multiLocationProgressLabel())
                                <div class="small fw-semibold mt-1">{{ $maintenanceLog->multiLocationProgressLabel() }}
                                    @if ($maintenanceLog->remainingLocations()->isNotEmpty())
                                        &middot; remaining: {{ $maintenanceLog->remainingLocations()->map(fn ($item) => $item->location?->name)->filter()->implode(', ') }}
                                    @endif
                                </div>
                            @endif
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted small text-uppercase">Vendor / quotation</div>
                            <div>{{ $maintenanceLog->vendor ?: '—' }} @if ($maintenanceLog->quotation_reference)<span class="text-muted">&middot; Ref: {{ $maintenanceLog->quotation_reference }}</span>@endif</div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-muted small text-uppercase">Room availability</div>
                            <div>
                                @if ($maintenanceLog->affects_room_availability)
                                    Affects availability @if ($maintenanceLog->roomUnit) &middot; {{ $maintenanceLog->roomUnit->room_number }} @endif
                                @else
                                    Not flagged
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white fw-semibold">Cost Implication</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-6 col-md-3"><div class="text-muted small text-uppercase">Estimated</div><div>₦{{ $maintenanceLog->estimated_cost !== null ? number_format($maintenanceLog->estimated_cost, 2) : '—' }}</div></div>
                        <div class="col-6 col-md-3"><div class="text-muted small text-uppercase">Quoted</div><div>₦{{ $maintenanceLog->quoted_cost !== null ? number_format($maintenanceLog->quoted_cost, 2) : '—' }}</div></div>
                        <div class="col-6 col-md-3"><div class="text-muted small text-uppercase">Approved</div><div>₦{{ $maintenanceLog->approved_cost !== null ? number_format($maintenanceLog->approved_cost, 2) : '—' }}</div></div>
                        <div class="col-6 col-md-3"><div class="text-muted small text-uppercase">Actual</div><div>₦{{ $maintenanceLog->actual_cost !== null ? number_format($maintenanceLog->actual_cost, 2) : '—' }}</div></div>
                        <div class="col-12">
                            <div class="alert alert-light border mb-0 mt-2">
                                <strong>Cost implication:</strong>
                                @if ($cost['amount'] !== null)
                                    ₦{{ number_format($cost['amount'], 2) }} <span class="text-muted small">({{ $cost['label'] }})</span>
                                @else
                                    —
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white fw-semibold">Progress Notes</div>
                <div class="card-body">
                    @if (auth()->user()->canany(['maintenance.update', 'maintenance.jobs.update', 'access_maintenance_dashboard']))
                        <form method="POST" action="{{ route('maintenance.notes.store', $maintenanceLog->id) }}" class="mb-3">
                            @csrf
                            <label class="form-label small fw-semibold">Add progress note</label>
                            <textarea name="body" class="form-control mb-2" rows="2" required maxlength="5000" placeholder="Initial status text, vendor feedback, progress update..."></textarea>
                            <button type="submit" class="btn btn-sm btn-outline-primary"><i class="fas fa-plus me-1"></i> Add note</button>
                        </form>
                    @endif
                    @forelse ($maintenanceLog->notes as $note)
                        <div class="border-bottom py-2">
                            <div class="small text-muted">{{ $note->user?->name ?? 'System / Import' }} &middot; {{ $note->created_at->format('d M Y H:i') }}</div>
                            <div style="white-space: pre-line;">{{ $note->body }}</div>
                        </div>
                    @empty
                        <p class="text-muted small mb-0">No progress notes yet.</p>
                    @endforelse
                </div>
            </div>

            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white fw-semibold">Attachments</div>
                <div class="card-body">
                    @if (auth()->user()->canany(['maintenance.update', 'maintenance.jobs.update', 'access_maintenance_dashboard']))
                        <form method="POST" action="{{ route('maintenance.attachments.store', $maintenanceLog->id) }}" enctype="multipart/form-data" class="row g-2 align-items-end mb-3">
                            @csrf
                            <div class="col-md-3">
                                <label class="form-label small">Type</label>
                                <select name="type" class="form-select form-select-sm">
                                    @foreach ($attachmentLabels as $key => $label)
                                        <option value="{{ $key }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small">Photo or document</label>
                                <input type="file" name="file" class="form-control form-control-sm" required accept=".pdf,.doc,.docx,.xls,.xlsx,image/*">
                            </div>
                            <div class="col-md-3">
                                <button type="submit" class="btn btn-sm btn-outline-primary w-100"><i class="fas fa-upload me-1"></i> Upload</button>
                            </div>
                        </form>
                    @endif

                    @php $attachmentsByType = $maintenanceLog->attachments->groupBy('type'); @endphp
                    @forelse ($attachmentsByType as $type => $attachments)
                        <h6 class="small fw-bold text-uppercase text-muted mt-3">{{ $attachmentLabels[$type] ?? ucfirst($type) }}</h6>
                        @foreach ($attachments as $attachment)
                            <div class="d-flex justify-content-between align-items-center border-bottom py-2 small">
                                <span>
                                    @if ($attachment->isImage())
                                        <img src="{{ route('maintenance.attachments.download', $attachment) }}" alt="{{ $attachment->original_name }}" style="max-height:60px;" class="rounded me-2 border">
                                    @else
                                        <i class="fas fa-file me-2 text-muted"></i>
                                    @endif
                                    <a href="{{ route('maintenance.attachments.download', $attachment) }}">{{ $attachment->original_name }}</a>
                                    <span class="text-muted"> &middot; {{ $attachment->uploader?->name ?? 'System' }} &middot; {{ $attachment->created_at->format('d M Y H:i') }}</span>
                                </span>
                                @if (auth()->user()->canany(['maintenance.update', 'maintenance.jobs.update', 'access_maintenance_dashboard']))
                                    <form method="POST" action="{{ route('maintenance.attachments.destroy', $attachment) }}" onsubmit="return confirm('Remove this attachment?');">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
                                    </form>
                                @endif
                            </div>
                        @endforeach
                    @empty
                        <p class="text-muted small mb-0">No attachments uploaded.</p>
                    @endforelse
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-semibold">Audit Trail</div>
                <div class="card-body">
                    @forelse ($maintenanceLog->events as $event)
                        <div class="border-bottom py-2 small">
                            <strong>{{ $eventLabels[$event->type] ?? $event->type }}</strong>
                            @if ($event->from_value || $event->to_value)
                                : {{ $event->type === 'urgency_changed' ? (\Modules\Maintenance\Models\MaintenanceLog::URGENCIES[$event->from_value] ?? 'Unset') : ($event->from_value ?? '—') }}
                                &rarr; {{ $event->type === 'urgency_changed' ? (\Modules\Maintenance\Models\MaintenanceLog::URGENCIES[$event->to_value] ?? $event->to_value) : ($event->to_value ?? '—') }}
                            @endif
                            @if ($event->reason)<div class="text-muted">Reason: {{ $event->reason }}</div>@endif
                            <div class="text-muted">{{ $event->user?->name ?? 'System' }} &middot; {{ $event->created_at->format('d M Y H:i') }}</div>
                        </div>
                    @empty
                        <p class="text-muted small mb-0">No workflow events logged yet.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white fw-semibold">Move Status</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('maintenance.toggle-status', $maintenanceLog->id) }}">
                        @csrf @method('PATCH')
                        <label class="form-label small">Status</label>
                        <select name="status" class="form-select mb-2">
                            @foreach (\Modules\Maintenance\Models\MaintenanceLog::STATUSES as $key => $label)
                                <option value="{{ $key }}" @selected($maintenanceLog->status === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn btn-gold w-100"><i class="fas fa-sync-alt me-1"></i> Update Status</button>
                    </form>
                    <div class="small text-muted mt-2">Urgent jobs cannot be moved on until an expected completion date is set. Critical jobs cannot stay unassigned.</div>
                </div>
            </div>

            @if ($maintenanceLog->image_url)
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white fw-semibold">Photo</div>
                    <div class="card-body">
                        <img src="{{ $maintenanceLog->image_url }}" alt="Maintenance photo" class="img-fluid rounded">
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection
