@extends('layouts.master')

@section('current-breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('banquet.orders.index') }}">Banquet</a></li>
    <li class="breadcrumb-item"><a href="{{ route('banquet.orders.show', $order->order_id) }}">Order #{{ $order->order_id }}</a></li>
    <li class="breadcrumb-item active">BEO</li>
@endsection

@section('page-content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 fw-bold mb-0">Banquet Event Order</h1>
            <p class="text-muted mb-0">Order {{ $order->order_id }} · {{ $latest ? 'Latest revision '.$latest->revision_no : 'No revision generated yet' }}</p>
        </div>
        <a href="{{ route('banquet.orders.show', $order->order_id) }}" class="btn btn-light">Back</a>
    </div>

    @if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if (session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif

    <form method="POST" action="{{ route('banquet.orders.beo.generate', $order->order_id) }}">
        @csrf
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3"><h5 class="mb-0">Event summary</h5></div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4"><span class="text-muted small d-block">Booker / contact</span><strong>{{ $document['top']['booker_contact'] }}</strong></div>
                    <div class="col-md-2"><span class="text-muted small d-block">PAX</span><strong>{{ $document['top']['pax'] }}</strong></div>
                    <div class="col-md-3"><span class="text-muted small d-block">Company</span><strong>{{ $document['top']['company'] }}</strong></div>
                    <div class="col-md-3"><span class="text-muted small d-block">Status</span><strong>{{ $document['top']['status'] }}</strong></div>
                    <div class="col-md-4"><span class="text-muted small d-block">Date(s)</span><strong>{{ $document['top']['event_day_date'] }}</strong></div>
                    <div class="col-md-4"><span class="text-muted small d-block">Venue(s)</span><strong>{{ $document['top']['venue_rooms'] ?: '—' }}</strong></div>
                    <div class="col-md-4"><span class="text-muted small d-block">Time</span><strong>{{ $document['top']['event_time'] ?: '—' }}</strong></div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3"><h5 class="mb-0">Event details</h5></div>
            <div class="card-body">
                <label class="form-label fw-bold">Agenda lines (one per line)</label>
                <textarea name="agenda" class="form-control" rows="4">{{ old('agenda', implode("\n", $document['agenda'] ?? [])) }}</textarea>
                <div class="form-text">Generated from the event days and menu. Edit before generating; edits become part of this revision.</div>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3"><h5 class="mb-0">Department instructions</h5></div>
            <div class="card-body">
                @foreach ($blocks as $department)
                    @php
                        $current = old('department_instructions.'.$department->code,
                            implode("\n", $document['departments'][$department->code]['instructions'] ?? ($department->default_instructions ?? [])));
                    @endphp
                    <div class="mb-3">
                        <label class="form-label fw-bold">{{ strtoupper($department->name) }}</label>
                        <textarea name="department_instructions[{{ $department->code }}]" class="form-control" rows="3">{{ $current }}</textarea>
                        <div class="form-text">One instruction per line. Kitchen, Finance, IT, Housekeeping, Engineering and Security are auto-filled where data exists.</div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3"><h5 class="mb-0">Finance and event notes</h5></div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">TIN number</label>
                        <input type="text" name="tin_number" class="form-control" value="{{ old('tin_number', $order->tin_number) }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Guest account no.</label>
                        <input type="text" name="guest_account_no" class="form-control" value="{{ old('guest_account_no', $order->guest_account_no) }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Internet password</label>
                        <input type="text" name="wifi_password" class="form-control" value="{{ old('wifi_password', $order->wifi_password) }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label d-block">Guarantee letter</label>
                        <div class="form-check form-switch mt-2">
                            <input type="hidden" name="guarantee_letter_attached" value="0">
                            <input class="form-check-input" type="checkbox" name="guarantee_letter_attached" value="1" id="guarantee_letter_attached"
                                @checked(old('guarantee_letter_attached', $order->guarantee_letter_attached))>
                            <label class="form-check-label" for="guarantee_letter_attached">Attached</label>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">AV / projector requirements</label>
                        <textarea name="av_requirements" class="form-control" rows="2">{{ old('av_requirements', $order->av_requirements) }}</textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Parking / security arrangement</label>
                        <textarea name="parking_arrangement" class="form-control" rows="2">{{ old('parking_arrangement', $order->parking_arrangement) }}</textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Billing instructions</label>
                        <textarea name="billing_instructions" class="form-control" rows="2">{{ old('billing_instructions', $order->billing_instructions) }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3"><h5 class="mb-0">Distribution to</h5></div>
            <div class="card-body">
                <div class="row g-2">
                    @foreach ($departments as $department)
                        <div class="col-md-4">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="distribution[]" value="{{ $department->code }}"
                                    id="dist-{{ $department->code }}"
                                    @checked(in_array($department->code, old('distribution', $document['distribution'] ?? []), true))>
                                <label class="form-check-label" for="dist-{{ $department->code }}">{{ $department->name }}</label>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <button type="submit" class="btn btn-gold btn-lg">
            <i class="fas fa-file-signature me-2"></i>Generate BEO
        </button>
    </form>

    @if ($order->beoRevisions->isNotEmpty())
        <div class="card border-0 shadow-sm mt-4">
            <div class="card-header bg-white py-3"><h5 class="mb-0">Revision history</h5></div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Rev</th>
                            <th>Status</th>
                            <th>Generated</th>
                            <th>Summary</th>
                            <th>Acknowledgement</th>
                            <th class="text-end">Files</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($order->beoRevisions as $revision)
                            @php
                                $ackStatus = $revision->acknowledgementStatus();
                                $ackCount = $revision->acknowledgedSharesCount();
                                $shareCount = $revision->sharesCount();
                            @endphp
                            <tr>
                                <td class="fw-bold">{{ $revision->revision_no }}</td>
                                <td>
                                    <span class="badge {{ $revision->status === 'current' ? 'bg-success' : 'bg-secondary' }}">{{ ucfirst($revision->status) }}</span>
                                    @if ($revision->isFullyAcknowledged())
                                        <span class="badge bg-success ms-1">Fully acknowledged</span>
                                    @endif
                                </td>
                                <td>{{ $revision->generated_at?->format('d M Y H:i') }}<br><small class="text-muted">{{ $revision->generator?->name ?? 'System' }}</small></td>
                                <td><small>{{ $revision->change_summary }}</small></td>
                                <td>
                                    @if ($ackStatus === 'not_shared')
                                        <span class="badge bg-light text-dark">Not shared</span>
                                    @elseif ($ackStatus === 'pending')
                                        <span class="badge bg-warning text-dark">Pending acknowledgement (0/{{ $shareCount }})</span>
                                    @elseif ($ackStatus === 'partially_acknowledged')
                                        <span class="badge bg-info text-dark">Partially acknowledged ({{ $ackCount }}/{{ $shareCount }})</span>
                                    @else
                                        <span class="badge bg-success">Fully acknowledged ({{ $ackCount }}/{{ $shareCount }})</span>
                                    @endif

                                    @foreach ($revision->shares as $share)
                                        <div class="small mt-2">
                                            <strong>{{ $share->department_name }}</strong>
                                            <span class="text-muted">({{ $share->email }})</span><br>
                                            @if ($share->isAcknowledged())
                                                <span class="text-success">
                                                    <i class="fas fa-check-circle me-1"></i>Acknowledged by {{ $share->acknowledged_name }} on {{ $share->acknowledged_at->format('d M Y H:i') }}
                                                </span>
                                            @else
                                                <span class="text-warning">
                                                    <i class="fas fa-clock me-1"></i>Awaiting acknowledgement
                                                </span>
                                                <span class="text-muted">&middot; shared {{ $share->sent_at?->format('d M Y H:i') }}</span>
                                            @endif
                                        </div>
                                    @endforeach
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('banquet.orders.beo.pdf', [$order->order_id, $revision->id]) }}" class="btn btn-sm btn-outline-danger">PDF</a>
                                    <a href="{{ route('banquet.orders.beo.docx', [$order->order_id, $revision->id]) }}" class="btn btn-sm btn-outline-primary">Word</a>
                                    <button type="button" class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#shareModal{{ $revision->id }}">Share</button>

                                    <div class="modal fade" id="shareModal{{ $revision->id }}" tabindex="-1">
                                        <div class="modal-dialog modal-dialog-centered text-start">
                                            <div class="modal-content">
                                                <form method="POST" action="{{ route('banquet.orders.beo.share', [$order->order_id, $revision->id]) }}">
                                                    @csrf
                                                    <div class="modal-header"><h5 class="modal-title">Share BEO rev {{ $revision->revision_no }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                                    <div class="modal-body">
                                                        @foreach ($departments as $department)
                                                            <div class="form-check">
                                                                <input class="form-check-input" type="checkbox" name="departments[]" value="{{ $department->code }}" id="share-{{ $revision->id }}-{{ $department->code }}"
                                                                    @checked(in_array($department->code, $revision->snapshot['distribution'] ?? [], true))>
                                                                <label class="form-check-label" for="share-{{ $revision->id }}-{{ $department->code }}">
                                                                    {{ $department->name }}
                                                                    @if (! $department->email)<span class="text-danger small">(no email configured)</span>@endif
                                                                </label>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="submit" class="btn btn-gold">Send email with PDF + Word</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection
