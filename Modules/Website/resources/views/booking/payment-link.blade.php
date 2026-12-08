@extends('website::layouts.master')

@section('title', 'Secure your booking')

@section('content')
<section class="py-5 bg-light">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4 p-md-5">
                        <h2 class="h4 fw-bold mb-1">Secure your reservation</h2>
                        <p class="text-muted mb-4">{{ setting('hotel_name', 'Hotel') }} · {{ $booking->booking_reference }}</p>

                        <div class="d-flex justify-content-between border-bottom py-2">
                            <span class="text-muted">Guest</span>
                            <span class="fw-bold">{{ $booking->guest_name }}</span>
                        </div>
                        <div class="d-flex justify-content-between border-bottom py-2">
                            <span class="text-muted">Stay</span>
                            <span class="fw-bold">
                                {{ $booking->check_in_date->format('d M Y') }} → {{ $booking->check_out_date->format('d M Y') }}
                            </span>
                        </div>
                        <div class="d-flex justify-content-between border-bottom py-2">
                            <span class="text-muted">Room</span>
                            <span class="fw-bold">{{ optional($booking->roomType)->name ?? 'Room' }}</span>
                        </div>
                        <div class="d-flex justify-content-between py-3">
                            <span class="fw-bold">Amount due now</span>
                            <span class="h4 mb-0 fw-bold text-primary">₦{{ number_format($amount, 2) }}</span>
                        </div>

                        <form method="POST" action="{{ route('website.booking.pay-link.pay', $token) }}">
                            @csrf
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-lock me-1"></i> Pay securely with Paystack
                            </button>
                        </form>
                        <p class="small text-muted text-center mt-3 mb-0">
                            This link expires {{ $booking->payment_link_expires_at?->format('d M Y, H:i') }} (WAT).
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
