@extends('layouts.master')

@section('title', 'Check Out Guest')

@section('page-content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-1 fw-bold">Check Out Guest</h1>
            <p class="text-muted mb-0">{{ $registration->full_name }} · {{ $registration->reservation_code ?? 'Registration #'.$registration->id }}</p>
        </div>
        <a href="{{ route('frontdesk.registrations.show', $registration) }}" class="btn btn-light">
            <i class="fas fa-arrow-left me-1"></i> Back
        </a>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3"><h5 class="mb-0">Stay</h5></div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="text-muted small text-uppercase">Guest</div>
                            <div class="fw-bold">{{ $registration->full_name }}</div>
                            <div class="small text-muted">{{ $registration->email ?? $registration->contact_number }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted small text-uppercase">Room</div>
                            <div class="fw-bold">{{ $registration->roomUnit?->room_number ?? $registration->room_allocation ?? 'Not assigned' }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted small text-uppercase">Confirmed stay</div>
                            <div class="fw-bold">
                                {{ $registration->check_in?->format('D, d M Y') }}
                                → {{ $registration->check_out?->format('D, d M Y') }}
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted small text-uppercase">Nightly rate</div>
                            <div class="fw-bold">₦{{ number_format($registration->room_rate ?? 0, 2) }}</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3"><h5 class="mb-0">Early departure charge</h5></div>
                <div class="card-body">
                    @if ($isEarly)
                        <div class="d-flex justify-content-between border-bottom py-2">
                            <span class="text-muted">Remaining confirmed nights</span>
                            <span class="fw-bold">{{ $remainingNights }}</span>
                        </div>
                        <div class="d-flex justify-content-between py-3">
                            <span class="text-muted">Charge before exception</span>
                            <span class="h4 mb-0 fw-bold text-danger">₦{{ number_format($remainingCharge, 2) }}</span>
                        </div>
                        <p class="small text-muted mb-0">
                            The guest is checking out before the confirmed departure date. The remaining confirmed
                            nights are charged unless a manager approves a waiver with a written reason.
                        </p>
                    @else
                        <p class="mb-0 text-muted">This is not an early departure. No remaining-night charge applies.</p>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3"><h5 class="mb-0">Confirm checkout</h5></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('frontdesk.registrations.checkout', $registration) }}">
                        @csrf

                        @if ($isEarly && $remainingCharge > 0)
                            <div class="mb-3">
                                <label class="form-label fw-bold">Charge action</label>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="early_departure_action" value="apply" id="actionApply"
                                        @checked(old('early_departure_action', 'apply') === 'apply')>
                                    <label class="form-check-label" for="actionApply">
                                        Charge the remaining nights (₦{{ number_format($remainingCharge, 2) }})
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="early_departure_action" value="waive" id="actionWaive"
                                        @checked(old('early_departure_action') === 'waive')>
                                    <label class="form-check-label" for="actionWaive">
                                        Waive the charge (manager approval required)
                                    </label>
                                </div>
                            </div>

                            <div id="waiverFields">
                                <div class="mb-3">
                                    <label class="form-label">Waiver note <span class="text-danger">*</span></label>
                                    <textarea name="early_departure_note" rows="3" class="form-control @error('early_departure_note') is-invalid @enderror">{{ old('early_departure_note') }}</textarea>
                                    @error('early_departure_note')<div class="invalid-feedback">{{ $message }}</div>@enderror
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
                            Checkout releases the room and completes the stay. The charge and waiver record are retained.
                        </div>

                        <button type="submit" class="btn btn-danger w-100"
                            onclick="return confirm('Confirm checkout for {{ addslashes($registration->full_name) }}?')">
                            <i class="fas fa-sign-out-alt me-1"></i> Confirm Checkout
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
        const apply = document.getElementById('actionApply');
        const waive = document.getElementById('actionWaive');
        const fields = document.getElementById('waiverFields');
        if (!fields || !waive) return;

        function sync() {
            fields.style.display = waive.checked ? 'block' : 'none';
        }
        waive.addEventListener('change', sync);
        if (apply) apply.addEventListener('change', sync);
        sync();
    })();
</script>
@endsection
