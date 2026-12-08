@extends('layouts.master')

@section('title', 'Cancel Booking')

@section('page-content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-1 fw-bold">Cancel Booking</h1>
            <p class="text-muted mb-0">{{ $booking->booking_reference }} · {{ $booking->guest_name }}</p>
        </div>
        <a href="{{ route('website.admin.bookings.show', $booking->id) }}" class="btn btn-light">
            <i class="fas fa-arrow-left me-1"></i> Back
        </a>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0">Reservation</h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="text-muted small text-uppercase">Guest</div>
                            <div class="fw-bold">{{ $booking->guest_name }}</div>
                            <div class="small text-muted">{{ $booking->guest_email }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted small text-uppercase">Room</div>
                            <div class="fw-bold">{{ optional($booking->roomType)->name ?? 'Room' }}</div>
                            <div class="small text-muted">{{ $booking->adults }} adult(s), {{ $booking->children }} child(ren)</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted small text-uppercase">Stay</div>
                            <div class="fw-bold">
                                {{ $booking->check_in_date->format('D, d M Y') }}
                                → {{ $booking->check_out_date->format('D, d M Y') }}
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted small text-uppercase">Payment</div>
                            <div class="fw-bold">
                                {{ ucfirst($booking->payment_status) }}
                                · ₦{{ number_format($booking->amount_paid ?? 0, 2) }} paid
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0">Cancellation policy</h5>
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between border-bottom py-2">
                        <span class="text-muted">Rate terms</span>
                        <span class="fw-bold">{{ ucfirst(str_replace('_', ' ', $policy['cancellation_type'])) }}</span>
                    </div>
                    <div class="d-flex justify-content-between border-bottom py-2">
                        <span class="text-muted">Free cancellation until</span>
                        <span class="fw-bold">{{ $policy['cutoff_at']->format('D, d M Y \a\t H:i') }} (WAT)</span>
                    </div>
                    <div class="d-flex justify-content-between border-bottom py-2">
                        <span class="text-muted">Check-in</span>
                        <span class="fw-bold">{{ $policy['check_in_at']->format('D, d M Y \a\t H:i') }} (WAT)</span>
                    </div>
                    <div class="d-flex justify-content-between border-bottom py-2">
                        <span class="text-muted">Status</span>
                        <span class="badge {{ $policy['is_free'] ? 'bg-success' : 'bg-danger' }}">
                            {{ $policy['is_free'] ? 'Within free window' : 'Late cancellation' }}
                        </span>
                    </div>
                    <div class="d-flex justify-content-between py-2">
                        <span class="text-muted">Charge before exception</span>
                        <span class="h5 mb-0 fw-bold text-danger">
                            ₦{{ number_format($policy['charge_amount'], 2) }}
                        </span>
                    </div>
                    <p class="small text-muted mt-3 mb-0">{{ $policy['terms'] }}</p>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0">Record cancellation</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('website.admin.bookings.cancel', $booking->id) }}">
                        @csrf

                        <div class="mb-3">
                            <label class="form-label">Channel <span class="text-danger">*</span></label>
                            <select name="channel" class="form-select @error('channel') is-invalid @enderror" required>
                                <option value="phone" @selected(old('channel') === 'phone')>Phone</option>
                                <option value="email" @selected(old('channel') === 'email')>Email</option>
                                <option value="walk_in" @selected(old('channel') === 'walk_in')>Walk-in</option>
                                <option value="ota" @selected(old('channel') === 'ota')>OTA / channel</option>
                                <option value="website" @selected(old('channel') === 'website')>Website</option>
                                <option value="staff" @selected(old('channel') === 'staff')>Staff action</option>
                            </select>
                            @error('channel')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Reason <span class="text-danger">*</span></label>
                            <textarea name="reason" rows="3" class="form-control @error('reason') is-invalid @enderror" required>{{ old('reason') }}</textarea>
                            @error('reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        @if ($policy['charge_amount'] > 0)
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" name="waive" value="1" id="waive"
                                    @checked(old('waive'))>
                                <label class="form-check-label" for="waive">
                                    Waive the ₦{{ number_format($policy['charge_amount'], 2) }} charge (manager approval required)
                                </label>
                            </div>

                            <div id="exceptionFields">
                                <div class="mb-3">
                                    <label class="form-label">Exception reason <span class="text-danger">*</span></label>
                                    <textarea name="exception_reason" rows="2" class="form-control @error('exception_reason') is-invalid @enderror">{{ old('exception_reason') }}</textarea>
                                    @error('exception_reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Approved by <span class="text-danger">*</span></label>
                                    <select name="approved_by" class="form-select @error('approved_by') is-invalid @enderror">
                                        <option value="">Select approver</option>
                                        @foreach ($approvers as $approver)
                                            <option value="{{ $approver->id }}" @selected(old('approved_by') == $approver->id)>{{ $approver->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('approved_by')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>
                        @endif

                        <div class="alert alert-warning small">
                            This cancellation is final. The charge and exception record are retained permanently.
                        </div>

                        <button type="submit" class="btn btn-danger w-100"
                            onclick="return confirm('Confirm this cancellation? This cannot be undone.')">
                            <i class="fas fa-ban me-1"></i> Confirm Cancellation
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    (function () {
        const waive = document.getElementById('waive');
        const fields = document.getElementById('exceptionFields');
        if (!waive || !fields) return;

        function sync() {
            fields.style.display = waive.checked ? 'block' : 'none';
        }
        waive.addEventListener('change', sync);
        sync();
    })();
</script>
@endsection
