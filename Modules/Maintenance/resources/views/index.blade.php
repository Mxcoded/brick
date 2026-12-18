@extends('layouts.master')

@section('page-content')
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h2 class="fw-bold mb-1"><i class="fas fa-tools me-2" style="color: var(--luxury-gold);"></i>Maintenance Jobs</h2>
            <p class="text-muted mb-0">Track and manage all maintenance jobs across departments</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('maintenance.dashboard') }}" class="btn btn-outline-dark"><i class="fas fa-tachometer-alt me-1"></i> Dashboard</a>
            <a href="{{ route('maintenance.pending-jobs') }}" class="btn btn-outline-primary"><i class="fas fa-file-alt me-1"></i> Pending Jobs</a>
            <a href="{{ route('maintenance.report') }}" class="btn btn-outline-success"><i class="fas fa-chart-bar me-1"></i> Reports</a>
            <a href="{{ route('maintenance.locations.index') }}" class="btn btn-outline-secondary"><i class="fas fa-map-marker-alt me-1"></i> Locations</a>
            <button class="btn btn-outline-dark" data-bs-toggle="modal" data-bs-target="#quickReportModal"><i class="fas fa-bolt me-1"></i> Quick Report</button>
            @canany(['maintenance.create', 'maintenance.jobs.create', 'access_maintenance_dashboard'])
                <a href="{{ route('maintenance.create') }}" class="btn btn-gold"><i class="fas fa-plus me-1"></i> New Job</a>
            @endcanany
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm border-0">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show shadow-sm border-0">
            <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @php
        $stats = [
            'total' => $logs->count(),
            'pending' => $logs->filter(fn ($log) => $log->isPending())->count(),
            'completed' => $logs->where('status', \Modules\Maintenance\Models\MaintenanceLog::STATUS_COMPLETED)->count(),
            'cancelled' => $logs->where('status', \Modules\Maintenance\Models\MaintenanceLog::STATUS_CANCELLED)->count(),
        ];
    @endphp

    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3"><div class="card border-0 shadow-sm bg-primary bg-opacity-10 h-100"><div class="card-body text-center py-3"><div class="fs-3 fw-bold text-primary">{{ $stats['total'] }}</div><div class="small text-muted text-uppercase">Total</div></div></div></div>
        <div class="col-6 col-md-3"><div class="card border-0 shadow-sm bg-warning bg-opacity-10 h-100"><div class="card-body text-center py-3"><div class="fs-3 fw-bold text-warning">{{ $stats['pending'] }}</div><div class="small text-muted text-uppercase">Pending</div></div></div></div>
        <div class="col-6 col-md-3"><div class="card border-0 shadow-sm bg-success bg-opacity-10 h-100"><div class="card-body text-center py-3"><div class="fs-3 fw-bold text-success">{{ $stats['completed'] }}</div><div class="small text-muted text-uppercase">Completed</div></div></div></div>
        <div class="col-6 col-md-3"><div class="card border-0 shadow-sm bg-danger bg-opacity-10 h-100"><div class="card-body text-center py-3"><div class="fs-3 fw-bold text-danger">{{ $stats['cancelled'] }}</div><div class="small text-muted text-uppercase">Cancelled</div></div></div></div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white fw-semibold"><i class="fas fa-list me-2" style="color: var(--luxury-gold);"></i>All Jobs</div>
        <div class="card-body p-0">
            @if ($logs->count())
                <div class="table-responsive">
                    <table id="logsTable" class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Pending maintenance job</th>
                                <th>Location</th>
                                <th>Department</th>
                                <th>Urgency</th>
                                <th>Assigned</th>
                                <th>Status</th>
                                <th>Expected completion</th>
                                <th>Cost implication</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($logs as $log)
                                @php $cost = $log->costImplication(); @endphp
                                <tr>
                                    <td class="text-muted">{{ $log->id }}</td>
                                    <td>
                                        <a href="{{ route('maintenance.show', $log->id) }}" class="text-decoration-none text-dark fw-medium">{{ Str::limit($log->nature_of_complaint, 65) }}</a>
                                        @if ($log->affects_room_availability)<div class="small text-danger"><i class="fas fa-bed me-1"></i>Affects room availability</div>@endif
                                    </td>
                                    <td class="small">
                                        {{ $log->locationDisplay() }}
                                        @if ($log->multiLocationProgressLabel())<div class="text-muted">{{ $log->multiLocationProgressLabel() }}</div>@endif
                                    </td>
                                    <td><span class="badge bg-dark">{{ $log->department }}</span></td>
                                    <td>
                                        @php
                                            $uClass = match ($log->urgency) { 'critical' => 'bg-danger', 'urgent' => 'bg-warning text-dark', 'normal' => 'bg-primary', default => 'bg-secondary' };
                                        @endphp
                                        <span class="badge {{ $uClass }}">{{ $log->urgencyLabel() }}</span>
                                    </td>
                                    <td class="small">{{ $log->assignee?->name ?? '—' }}</td>
                                    <td>
                                        <div class="dropdown">
                                            <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">{{ $log->statusLabel() }}</button>
                                            <ul class="dropdown-menu shadow-sm">
                                                @foreach (\Modules\Maintenance\Models\MaintenanceLog::STATUSES as $st => $label)
                                                    <li>
                                                        <form method="POST" action="{{ route('maintenance.toggle-status', $log->id) }}">
                                                            @csrf @method('PATCH')
                                                            <input type="hidden" name="status" value="{{ $st }}">
                                                            <button type="submit" class="dropdown-item small {{ $log->status === $st ? 'active' : '' }}" @disabled($log->status === $st)>{{ $label }}</button>
                                                        </form>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    </td>
                                    <td class="small">
                                        {{ $log->expected_completion_date?->format('d M Y') ?? '—' }}
                                        @if ($log->isOverdue())<div class="text-danger fw-semibold">{{ $log->daysOverdue() }} days overdue</div>@endif
                                    </td>
                                    <td class="small text-end text-nowrap">
                                        @if ($cost['amount'] !== null)
                                            ₦{{ number_format($cost['amount'], 2) }}
                                            <div class="text-muted">{{ $cost['label'] }}</div>
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td>
                                        <div class="d-flex gap-1">
                                            <a href="{{ route('maintenance.show', $log->id) }}" class="btn btn-sm btn-outline-dark" title="View"><i class="fas fa-eye"></i></a>
                                            @canany(['maintenance.update', 'maintenance.jobs.update', 'access_maintenance_dashboard'])
                                                <a href="{{ route('maintenance.edit', $log->id) }}" class="btn btn-sm btn-outline-primary" title="Edit"><i class="fas fa-edit"></i></a>
                                            @endcanany
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="text-center py-5">
                    <i class="fas fa-tools fa-4x text-muted mb-3"></i>
                    <h5 class="text-muted">No Maintenance Jobs Yet</h5>
                    <p class="text-muted">Create the first maintenance job to get started.</p>
                    <a href="{{ route('maintenance.create') }}" class="btn btn-gold"><i class="fas fa-plus me-1"></i> Create First Job</a>
                </div>
            @endif
        </div>
    </div>

    <div class="modal fade" id="quickReportModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header border-0" style="background: #C8A165; color: #fff;">
                    <h5 class="modal-title fw-bold"><i class="fas fa-bolt me-2"></i>Quick Report</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="{{ route('maintenance.quick-store') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Your Name <span class="text-danger">*</span></label>
                            <input type="text" name="lodged_by" class="form-control" value="{{ old('lodged_by', Auth::user()->name) }}" required>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-7">
                                <label class="form-label fw-semibold">Location <span class="text-danger">*</span></label>
                                <input type="text" name="location" class="form-control" placeholder="e.g. Room 204, Lobby" required>
                            </div>
                            <div class="col-5">
                                <label class="form-label fw-semibold">Department</label>
                                <select name="department" class="form-select" required>
                                    <option value="">Select</option>
                                    @foreach (\Modules\Maintenance\Models\MaintenanceLog::DEPARTMENTS as $key => $label)
                                        <option value="{{ $key }}" @selected($key === 'Maintenance')>{{ $key }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Legacy priority</label>
                            <select name="priority" class="form-select">
                                @foreach (\Modules\Maintenance\Models\MaintenanceLog::PRIORITIES as $key => $label)
                                    <option value="{{ $key }}" @selected($key === 'medium')>{{ $label }}</option>
                                @endforeach
                            </select>
                            <div class="form-text">Quick reports are triaged as Normal until maintenance sets urgency.</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Description <span class="text-danger">*</span></label>
                            <textarea name="nature_of_complaint" class="form-control" rows="3" required></textarea>
                        </div>
                        <div class="mb-2">
                            <label class="form-label fw-semibold">Photo <span class="text-muted small fw-normal">(optional)</span></label>
                            <input type="file" name="image" class="form-control" accept="image/*">
                        </div>
                        <input type="hidden" name="complaint_datetime" value="{{ now()->format('Y-m-d\TH:i') }}">
                        <input type="hidden" name="received_by" value="{{ Auth::user()->name }}">
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="submit" class="btn btn-gold w-100"><i class="fas fa-paper-plane me-1"></i> Submit Report</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('page-scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (window.jQuery && jQuery.fn.DataTable && document.getElementById('logsTable')) {
        jQuery('#logsTable').DataTable({ pageLength: 25, order: [[0, 'desc']], columnDefs: [{ targets: [9], orderable: false }] });
    }
});
</script>
@endsection
