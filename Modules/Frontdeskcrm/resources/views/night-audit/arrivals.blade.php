@extends('layouts.master')

@section('title', 'No-show Arrivals')
@section('page-content')

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1 fw-bold">Arrivals / No-show Review</h4>
            <p class="text-muted mb-0">Arrivals past the {{ setting('check_in_time', '15:00') }} check-in cut-off. Record a contact attempt before marking a no-show.</p>
        </div>
        <a href="{{ route('frontdesk.night-audit.index') }}" class="btn btn-light">
            <i class="fas fa-arrow-left me-1"></i> Night Audit
        </a>
    </div>

    @if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if (session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif

    @php($policy = app(\Modules\Frontdeskcrm\Services\CancellationPolicyService::class))

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3">
            <h5 class="mb-0">Reserved stays</h5>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Guest</th>
                        <th>Room</th>
                        <th>Check-in</th>
                        <th>First-night charge</th>
                        <th style="min-width: 320px">Contact attempt / action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($registrations as $registration)
                        <tr>
                            <td>
                                <div class="fw-bold">{{ $registration->full_name }}</div>
                                <small class="text-muted">{{ $registration->email ?? $registration->contact_number }}</small>
                            </td>
                            <td>{{ $registration->roomUnit?->room_number ?? $registration->roomType?->name ?? '—' }}</td>
                            <td>{{ $registration->check_in?->format('D, d M Y') }}</td>
                            <td class="fw-bold text-danger">₦{{ number_format($policy->firstNightAmount($registration), 2) }}</td>
                            <td>
                                <form method="POST" action="{{ route('frontdesk.registrations.no-show', $registration) }}" class="d-flex gap-2"
                                    onsubmit="return confirm('Mark {{ addslashes($registration->full_name) }} as no-show and post the first-night charge?')">
                                    @csrf
                                    <input type="text" name="contact_note" class="form-control form-control-sm @error('contact_note') is-invalid @enderror"
                                        placeholder="Call/WhatsApp attempt, date and outcome" required minlength="5">
                                    <button class="btn btn-sm btn-danger text-nowrap">Mark no-show</button>
                                </form>
                                @error('contact_note')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center py-4 text-muted">No reserved arrivals past the cut-off.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <h5 class="mb-0">Website bookings without a stay record</h5>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Guest</th>
                        <th>Reference</th>
                        <th>Room</th>
                        <th>Check-in</th>
                        <th>First-night charge</th>
                        <th style="min-width: 320px">Contact attempt / action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($bookings as $booking)
                        <tr>
                            <td>
                                <div class="fw-bold">{{ $booking->guest_name }}</div>
                                <small class="text-muted">{{ $booking->guest_email }}</small>
                            </td>
                            <td>{{ $booking->booking_reference }}</td>
                            <td>{{ $booking->roomType?->name ?? '—' }}</td>
                            <td>{{ $booking->check_in_date?->format('D, d M Y') }}</td>
                            <td class="fw-bold text-danger">₦{{ number_format($policy->firstNightAmount($booking), 2) }}</td>
                            <td>
                                <form method="POST" action="{{ route('frontdesk.bookings.no-show', $booking) }}" class="d-flex gap-2"
                                    onsubmit="return confirm('Mark {{ addslashes($booking->guest_name) }} as no-show and post the first-night charge?')">
                                    @csrf
                                    <input type="text" name="contact_note" class="form-control form-control-sm @error('contact_note') is-invalid @enderror"
                                        placeholder="Call/WhatsApp attempt, date and outcome" required minlength="5">
                                    <button class="btn btn-sm btn-danger text-nowrap">Mark no-show</button>
                                </form>
                                @error('contact_note')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center py-4 text-muted">No website bookings past the cut-off without a stay record.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
