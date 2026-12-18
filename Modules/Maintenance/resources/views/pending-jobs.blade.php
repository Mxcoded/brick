@extends('layouts.master')

@section('page-content')
    @php
        $filters = $report['filters'];
        $summary = $report['summary'];
        $meta = $report['meta'];
        $options = $report['filter_options'];
        $activeFilters = array_filter($filters, fn ($value) => $value !== null && $value !== '' && $value !== false && $value !== 0, ARRAY_FILTER_USE_BOTH);
    @endphp

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h2 class="fw-bold mb-1"><i class="fas fa-file-alt me-2" style="color: var(--luxury-gold);"></i>Pending Jobs Report</h2>
            <p class="text-muted mb-0">{{ $meta['hotel_name'] }} &middot; {{ $meta['branch'] }} &middot; {{ $meta['report_date'] }} {{ $meta['report_time'] }}</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('maintenance.index') }}" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i> Jobs</a>
            <a href="{{ route('maintenance.pending-jobs.pdf', request()->query()) }}" class="btn btn-outline-danger"><i class="fas fa-file-pdf me-1"></i> PDF</a>
            <a href="{{ route('maintenance.pending-jobs.excel', request()->query()) }}" class="btn btn-outline-success"><i class="fas fa-file-excel me-1"></i> Excel</a>
            @can('maintenance.reports.share')
                <form method="POST" action="{{ route('maintenance.pending-jobs.share') }}" class="d-inline">
                    @csrf
                    @foreach (request()->query() as $key => $value)
                        @if (is_scalar($value))
                            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                        @endif
                    @endforeach
                    <button type="submit" class="btn btn-gold"><i class="fas fa-share me-1"></i> Share Report</button>
                </form>
            @endcan
        </div>
    </div>

    @if (session('success'))<div class="alert alert-success alert-dismissible fade show">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>@endif
    @if (session('error'))<div class="alert alert-danger alert-dismissible fade show">{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>@endif
    @if ($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('maintenance.pending-jobs') }}" class="row g-3">
                <div class="col-md-3 col-lg-2">
                    <label class="form-label small">Branch</label>
                    <select name="branch" class="form-select form-select-sm">
                        <option value="">All branches</option>
                        @foreach ($options['branches'] as $key => $label)
                            <option value="{{ $key }}" @selected($filters['branch'] === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 col-lg-2">
                    <label class="form-label small">Urgency</label>
                    <select name="urgency" class="form-select form-select-sm">
                        <option value="">All urgencies</option>
                        @foreach ($options['urgencies'] as $key => $label)
                            <option value="{{ $key }}" @selected($filters['urgency'] === $key)>{{ $label }}</option>
                        @endforeach
                        <option value="unset" @selected($filters['urgency'] === 'unset')>Urgency to be set</option>
                    </select>
                </div>
                <div class="col-md-3 col-lg-2">
                    <label class="form-label small">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">Pending (default)</option>
                        @foreach ($options['statuses'] as $key => $label)
                            <option value="{{ $key }}" @selected($filters['status'] === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 col-lg-2">
                    <label class="form-label small">Location</label>
                    <select name="location_id" class="form-select form-select-sm">
                        <option value="">All locations</option>
                        @foreach ($options['locations'] as $location)
                            <option value="{{ $location->id }}" @selected((int) $filters['location_id'] === $location->id)>{{ $location->name }} ({{ $options['branches'][$location->branch] ?? $location->branch }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 col-lg-2">
                    <label class="form-label small">Vendor</label>
                    <select name="vendor" class="form-select form-select-sm">
                        <option value="">All vendors</option>
                        @foreach ($options['vendors'] as $vendor)
                            <option value="{{ $vendor }}" @selected($filters['vendor'] === $vendor)>{{ $vendor }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 col-lg-2">
                    <label class="form-label small">Include completed (last N days)</label>
                    <input type="number" min="0" name="include_completed_days" class="form-control form-control-sm" value="{{ $filters['include_completed_days'] }}" placeholder="e.g. 30">
                </div>
                <div class="col-md-3 col-lg-2">
                    <label class="form-label small">Reported from</label>
                    <input type="date" name="from" class="form-control form-control-sm" value="{{ $filters['from'] }}">
                </div>
                <div class="col-md-3 col-lg-2">
                    <label class="form-label small">Reported to</label>
                    <input type="date" name="to" class="form-control form-control-sm" value="{{ $filters['to'] }}">
                </div>
                <div class="col-md-3 col-lg-2">
                    <div class="form-check mt-4 pt-1">
                        <input type="checkbox" name="overdue_only" value="1" class="form-check-input" id="overdueOnly" @checked($filters['overdue_only'])>
                        <label class="form-check-label small" for="overdueOnly">Overdue only</label>
                    </div>
                </div>
                <div class="col-md-6 col-lg-6 d-flex align-items-end gap-2">
                    <button type="submit" class="btn btn-gold btn-sm"><i class="fas fa-filter me-1"></i> Apply Filters</button>
                    <a href="{{ route('maintenance.pending-jobs') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                </div>
            </form>
            <div class="small text-muted mt-2">Filters used: {{ $report['filter_summary'] }}</div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-2"><div class="card border-0 shadow-sm h-100"><div class="card-body text-center py-3"><div class="fs-3 fw-bold">{{ $summary['total_pending'] }}</div><div class="small text-muted text-uppercase">Total pending</div></div></div></div>
        <div class="col-6 col-lg-2"><div class="card border-0 shadow-sm h-100 border-start border-danger border-4"><div class="card-body text-center py-3"><div class="fs-3 fw-bold text-danger">{{ $summary['urgency_counts']['critical'] }}</div><div class="small text-muted text-uppercase">Critical</div></div></div></div>
        <div class="col-6 col-lg-2"><div class="card border-0 shadow-sm h-100 border-start border-warning border-4"><div class="card-body text-center py-3"><div class="fs-3 fw-bold text-warning">{{ $summary['urgency_counts']['urgent'] }}</div><div class="small text-muted text-uppercase">Urgent</div></div></div></div>
        <div class="col-6 col-lg-2"><div class="card border-0 shadow-sm h-100 border-start border-primary border-4"><div class="card-body text-center py-3"><div class="fs-3 fw-bold text-primary">{{ $summary['urgency_counts']['normal'] }}</div><div class="small text-muted text-uppercase">Normal</div></div></div></div>
        <div class="col-6 col-lg-2"><div class="card border-0 shadow-sm h-100 {{ $summary['overdue_count'] > 0 ? 'bg-danger bg-opacity-10' : '' }}"><div class="card-body text-center py-3"><div class="fs-3 fw-bold {{ $summary['overdue_count'] > 0 ? 'text-danger' : 'text-secondary' }}">{{ $summary['overdue_count'] }}</div><div class="small text-muted text-uppercase">Overdue</div></div></div></div>
        <div class="col-6 col-lg-2"><div class="card border-0 shadow-sm h-100"><div class="card-body text-center py-3"><div class="fs-3 fw-bold text-info">{{ $summary['awaiting_total_count'] }}</div><div class="small text-muted text-uppercase">Awaiting quote/approval</div></div></div></div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body small">
            <strong>Awaiting quotation:</strong> {{ $summary['awaiting_quotation_count'] }} &middot;
            <strong>Awaiting approval:</strong> {{ $summary['awaiting_approval_count'] }} &middot;
            <strong>Cost implication by urgency:</strong>
            Critical ₦{{ number_format($summary['cost_by_urgency']['critical'], 2) }} &middot;
            Urgent ₦{{ number_format($summary['cost_by_urgency']['urgent'], 2) }} &middot;
            Normal ₦{{ number_format($summary['cost_by_urgency']['normal'], 2) }}
            @if ($summary['urgency_counts']['unset'] > 0)
                &middot; Urgency to be set: {{ $summary['urgency_counts']['unset'] }} (₦{{ number_format($summary['cost_by_urgency']['unset'], 2) }})
            @endif
            &middot; <strong>Total cost implication:</strong> ₦{{ number_format($summary['total_cost_implication'], 2) }}
        </div>
    </div>

    @if ($report['to_prioritise']->isNotEmpty())
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white fw-semibold"><i class="fas fa-list-ol me-2 text-primary"></i>To prioritise (Normal, no expected completion date) <span class="badge bg-primary">{{ $report['to_prioritise']->count() }}</span></div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light"><tr><th>Job</th><th>Location</th><th>Status</th><th>Days waiting</th><th></th></tr></thead>
                        <tbody>
                            @foreach ($report['to_prioritise'] as $normal)
                                <tr>
                                    <td>{{ $normal->nature_of_complaint }}</td>
                                    <td>{{ $normal->locationDisplay() }}</td>
                                    <td>{{ $normal->statusLabel() }}</td>
                                    <td>{{ $normal->daysWaiting() }}</td>
                                    <td class="text-end"><a href="{{ route('maintenance.edit', $normal->id) }}" class="btn btn-sm btn-outline-primary">Prioritise</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    @php $serial = 0; @endphp
    @foreach ($report['groups'] as $urgency => $logs)
        @if ($logs->isNotEmpty())
            <div class="card border-0 shadow-sm mb-4 report-group urgency-{{ $urgency }}">
                <div class="card-header bg-white fw-bold d-flex justify-content-between align-items-center">
                    <span>
                        <span class="urgency-dot urgency-dot-{{ $urgency }}"></span>
                        {{ $report['group_labels'][$urgency] }}
                    </span>
                    <span class="badge bg-dark">{{ $logs->count() }}</span>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0 report-table">
                        <thead class="table-light">
                            <tr>
                                <th>S/N</th>
                                <th>Pending maintenance job</th>
                                <th>Location</th>
                                <th>Level of urgency</th>
                                <th>Status</th>
                                <th>Expected date of completion</th>
                                <th>Cost implication (₦)</th>
                                <th>Vendor</th>
                                <th>Days waiting</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($logs as $log)
                                @php
                                    $serial++;
                                    $cost = $log->costImplication();
                                    $remaining = $log->remainingLocations()->map(fn ($item) => $item->location?->name)->filter()->implode(', ');
                                @endphp
                                <tr class="urgency-row urgency-row-{{ $log->urgency ?: 'unset' }}">
                                    <td>{{ $serial }}</td>
                                    <td>
                                        <strong>{{ $log->nature_of_complaint }}</strong>
                                        @if ($log->affects_room_availability)<div class="small text-danger"><i class="fas fa-bed me-1"></i>Affects room availability @if ($log->roomUnit) ({{ $log->roomUnit->room_number }}) @endif</div>@endif
                                    </td>
                                    <td>
                                        {{ $log->locationDisplay() }}
                                        @if ($log->multiLocationProgressLabel())
                                            <div class="small"><strong>{{ $log->multiLocationProgressLabel() }}</strong>@if ($remaining) &middot; remaining: {{ $remaining }}@endif</div>
                                        @endif
                                    </td>
                                    <td><span class="badge {{ $log->urgency === 'critical' ? 'bg-danger' : ($log->urgency === 'urgent' ? 'bg-warning text-dark' : ($log->urgency === 'normal' ? 'bg-primary' : 'bg-secondary')) }}">{{ $log->urgencyLabel() }}</span></td>
                                    <td>
                                        {{ $log->statusLabel() }}
                                        @if ($log->awaitingQuotationDays() !== null)<div class="small text-muted">{{ $log->awaitingQuotationDays() }} days awaiting quotation</div>@endif
                                        @if ($log->awaitingApprovalDays() !== null)<div class="small text-muted">{{ $log->awaitingApprovalDays() }} days awaiting approval</div>@endif
                                    </td>
                                    <td>
                                        {{ $log->expected_completion_date?->format('d M Y') ?? '—' }}
                                        @if ($log->isOverdue())<div class="small fw-bold text-danger">Overdue {{ $log->daysOverdue() }} days</div>@endif
                                    </td>
                                    <td class="text-nowrap">
                                        @if ($cost['amount'] !== null)
                                            ₦{{ number_format($cost['amount'], 2) }}
                                            <div class="small text-muted">({{ $cost['label'] }})</div>
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td>{{ $log->vendor ?: '—' }}</td>
                                    <td>{{ $log->daysWaiting() }}</td>
                                    <td class="text-end"><a href="{{ route('maintenance.show', $log->id) }}" class="btn btn-sm btn-outline-dark"><i class="fas fa-eye"></i></a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    @endforeach

    @if ($report['logs']->isEmpty())
        <div class="alert alert-info">No maintenance jobs match the current filters.</div>
    @endif

    @if ($recentSends->isNotEmpty())
        <div class="card border-0 shadow-sm mt-4">
            <div class="card-header bg-white fw-semibold">Recent Report Sends</div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light"><tr><th>Date</th><th>Trigger</th><th>By</th><th>Recipients</th><th>Status</th></tr></thead>
                    <tbody>
                        @foreach ($recentSends as $send)
                            <tr>
                                <td>{{ $send->created_at->format('d M Y H:i') }}</td>
                                <td>{{ ucfirst($send->trigger) }}</td>
                                <td>{{ $send->generator?->name ?? 'System / Scheduler' }}</td>
                                <td>{{ implode(', ', $send->recipients ?? []) ?: '—' }}</td>
                                <td><span class="badge bg-{{ $send->status === 'sent' ? 'success' : ($send->status === 'failed' ? 'danger' : 'secondary') }}">{{ ucfirst($send->status) }}</span>@if ($send->error)<div class="small text-danger">{{ $send->error }}</div>@endif</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection

@section('styles')
<style>
    .urgency-dot { display:inline-block; width:10px; height:10px; border-radius:50%; margin-right:6px; }
    .urgency-dot-critical { background:#b42318; } .urgency-dot-urgent { background:#b54708; } .urgency-dot-normal { background:#175cd3; } .urgency-dot-unset { background:#667085; }
    .urgency-row-critical td { background:#fef3f2; border-left:4px solid #b42318; }
    .urgency-row-urgent td { background:#fffaeb; border-left:4px solid #b54708; }
    .urgency-row-normal td { background:#eff8ff; border-left:4px solid #175cd3; }
    .urgency-row-unset td { background:#f2f4f7; border-left:4px solid #667085; }
    @media print {
        .urgency-row-critical td, .urgency-row-urgent td, .urgency-row-normal td, .urgency-row-unset td { background:#fff !important; border-left:3px solid #000 !important; }
        .btn, .card-header .badge { display:none !important; }
    }
</style>
@endsection
