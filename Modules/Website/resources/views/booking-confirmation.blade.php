@extends('website::layouts.master')

@section('title', 'Booking Details')

@section('content')
    <section class="py-5 bg-light">
        <div class="container">
            {{-- Progress Indicator --}}
            @include('website::partials.booking-progress', ['step' => 4])

            <div class="row justify-content-center">
                <div class="col-lg-8">
                    
                    {{-- NO-PRINT AREA: Navigation/Success Messages --}}
                    <div class="d-print-none mb-4">
                        @if(session('success'))
                            <div class="alert alert-success border-0 shadow-sm rounded-3 d-flex align-items-center">
                                <i class="fas fa-check-circle fa-lg me-3"></i>
                                <div>
                                    <h5 class="mb-0 fw-bold">Success!</h5>
                                    <p class="mb-0 small">{{ session('success') }}</p>
                                </div>
                            </div>
                        @endif
                        
                        <a href="{{ route('website.home') }}" class="btn btn-outline-secondary btn-sm">
                            <i class="fas fa-arrow-left me-2"></i> Return to Home
                        </a>
                    </div>

                    {{-- PRINTABLE CARD: The Actual Receipt --}}
                    <div class="card border-0 shadow-sm rounded-3 overflow-hidden" id="printableArea">
                        
                        {{-- Header (Branded) --}}
                        <div class="card-header bg-white border-bottom p-4 d-flex justify-content-between align-items-center">
                            <div>
                                <h5 class="fw-bold text-dark mb-0 text-uppercase">
                                    @if(isset($isGroupBooking) && $isGroupBooking)
                                        Group Booking @if($booking->status === 'confirmed')Receipt @else Invoice @endif
                                    @else
                                        Booking @if($booking->status === 'confirmed')Receipt @else Invoice @endif
                                    @endif
                                </h5>
                                <div class="mt-1">
                                    Payment Status: <span class="badge {{ $booking->payment_status === 'paid' ? 'bg-success' : ($booking->payment_status === 'partial' ? 'bg-info text-dark' : 'bg-warning text-dark') }}">
                                        @if($booking->payment_status === 'paid') Paid @elseif($booking->payment_status === 'partial') Deposit Paid @else Payment Pending @endif
                                    </span>
                                    @if(isset($isGroupBooking) && $isGroupBooking)
                                        <span class="badge bg-info ms-1">{{ $groupedBookings->count() }} Rooms</span>
                                    @endif
                                </div>
                            </div>
                            <div class="text-end">
                                <small class="text-muted d-block">Reference</small>
                                <span class="h4 fw-bold text-primary">{{ $booking->booking_group_id ?? $booking->booking_reference }}</span>
                            </div>
                        </div>

                        <div class="card-body p-5">
                            
                            {{-- Guest Info --}}
                            <div class="text-center mb-5">
                                <h2 class="fw-bold text-dark mb-1">Hello, {{ $booking->guest_name }}</h2>
                                <p class="text-muted">
                                    <i class="fas fa-envelope me-1"></i> {{ $booking->guest_email }} &bull; 
                                    <i class="fas fa-phone ms-1 me-1"></i> {{ $booking->guest_phone }}
                                </p>
                            </div>

                            {{-- Stay Details Grid --}}
                            <div class="row g-4 mb-5 p-4 bg-light rounded-3 border">
                                <div class="col-6 col-md-3 text-center border-end">
                                    <small class="text-muted text-uppercase fw-bold d-block mb-1">Check-in</small>
                                    <span class="fw-bold text-dark fs-5">{{ $booking->check_in_date->format('M d') }}</span>
                                    <small class="d-block text-muted">{{ $booking->check_in_date->format('Y') }}</small>
                                </div>
                                <div class="col-6 col-md-3 text-center border-end-md">
                                    <small class="text-muted text-uppercase fw-bold d-block mb-1">Check-out</small>
                                    <span class="fw-bold text-dark fs-5">{{ $booking->check_out_date->format('M d') }}</span>
                                    <small class="d-block text-muted">{{ $booking->check_out_date->format('Y') }}</small>
                                </div>
                                <div class="col-6 col-md-3 text-center border-end">
                                    <small class="text-muted text-uppercase fw-bold d-block mb-1">Nights</small>
                                    <span class="fw-bold text-dark fs-5">
                                        {{ $booking->check_in_date->diffInDays($booking->check_out_date) ?: 1 }}
                                    </span>
                                </div>
                                <div class="col-6 col-md-3 text-center">
                                    <small class="text-muted text-uppercase fw-bold d-block mb-1">
                                        @if(isset($isGroupBooking) && $isGroupBooking) Rooms @else Guests @endif
                                    </small>
                                    <span class="fw-bold text-dark fs-5">
                                        @if(isset($isGroupBooking) && $isGroupBooking)
                                            {{ $groupedBookings->count() }}
                                        @else
                                            {{ $booking->adults }} Ad, {{ $booking->children }} Ch
                                        @endif
                                    </span>
                                </div>
                            </div>

                            {{-- Room Type & Payment --}}
                            <div class="mb-4">
                                <table class="table table-borderless">
                                    <tbody>
                                        @if(isset($isGroupBooking) && $isGroupBooking && isset($groupedBookings))
                                            {{-- GROUPED BOOKINGS: Show all rooms --}}
                                            @php
                                                $groupedByType = $groupedBookings->groupBy(fn($b) => optional($b->roomType)->name ?? 'Room');
                                            @endphp
                                            @foreach($groupedByType as $typeName => $bookingsOfType)
                                                <tr>
                                                    <td class="ps-0">
                                                        <span class="fw-bold text-dark d-block">{{ $typeName }}</span>
                                                        <small class="text-muted">{{ $bookingsOfType->count() }} room(s) × {{ $booking->check_in_date->diffInDays($booking->check_out_date) ?: 1 }} nights</small>
                                                    </td>
                                                    <td class="text-end fw-bold pe-0 align-middle">
                                                        ₦{{ number_format($bookingsOfType->sum(fn ($b) => (float) $b->total_amount - (float) $b->addons->sum(fn ($a) => (float) $a->pivot->total)), 2) }}
                                                    </td>
                                                </tr>
                                            @endforeach
                                            
                                            {{-- Show individual booking references --}}
                                            <tr>
                                                <td colspan="2" class="ps-0 pt-3">
                                                    <small class="text-muted d-block mb-2">Individual Booking References:</small>
                                                    @foreach($groupedBookings as $gb)
                                                        <span class="badge bg-light text-dark border me-1 mb-1">
                                                            {{ $gb->booking_reference }} - {{ optional($gb->roomType)->name ?? 'Room' }}
                                                        </span>
                                                    @endforeach
                                                </td>
                                            </tr>
                                        @else
                                            {{-- SINGLE BOOKING --}}
                                            <tr>
                                                <td class="ps-0">
                                                    <span class="fw-bold text-dark d-block">{{ optional($booking->roomType)->name ?? optional($booking->room)->name ?? 'Room' }}</span>
                                                    <small class="text-muted">Accommodation Charge (Room assigned at check-in)</small>
                                                </td>
                                                <td class="text-end fw-bold pe-0 align-middle">
                                                    ₦{{ number_format((float) $booking->total_amount - (float) $booking->addons->sum(fn ($a) => (float) $a->pivot->total), 2) }}
                                                </td>
                                            </tr>
                                        @endif
                                        
                                        @php
                                            $displayTotal = isset($totalAmount) ? $totalAmount : $booking->total_amount;
                                            $amountPaid = isset($groupedBookings) ? $groupedBookings->sum('amount_paid') : ($booking->amount_paid ?? 0);
                                        @endphp
                                        
                                        @if($amountPaid > 0)
                                        <tr>
                                            <td class="ps-0 text-success"><i class="fas fa-check-circle me-1"></i> Amount Paid</td>
                                            <td class="text-end text-success fw-bold pe-0">- ₦{{ number_format($amountPaid, 2) }}</td>
                                        </tr>
                                        @endif
                                        <tr class="border-top">
                                            <td class="ps-0 pt-3 h5 fw-bold">Total Due</td>
                                            <td class="text-end pt-3 h4 fw-bold text-primary pe-0">
                                                ₦{{ number_format($displayTotal - $amountPaid, 2) }}
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            @php
                                $confAddons = $groupedBookings
                                    ->flatMap(fn ($b) => $b->addons)
                                    ->unique(fn ($a) => $a->pivot->addon_id);
                            @endphp
                            @if ($confAddons->isNotEmpty())
                                <div class="mb-4">
                                    <h6 class="fw-bold text-dark mb-3"><i class="fas fa-gift me-2"></i>Extras
                                        &amp; Add-ons</h6>
                                    <table class="table table-borderless">
                                        <tbody>
                                            @foreach ($confAddons as $addon)
                                                <tr>
                                                    <td class="ps-0">
                                                        <span class="fw-bold text-dark d-block">{{ $addon->pivot->name }}</span>
                                                        <small class="text-muted">
                                                            @if ((int) $addon->pivot->quantity > 1){{ (int) $addon->pivot->quantity }} &times; @endif
                                                            ₦{{ number_format((float) $addon->pivot->price, 2) }}
                                                            @if ($addon->pivot->is_per_night) &times; {{ $booking->check_in_date->diffInDays($booking->check_out_date) ?: 1 }} nights @endif
                                                        </small>
                                                    </td>
                                                    <td class="text-end fw-bold pe-0 align-middle">₦{{ number_format((float) $addon->pivot->total, 2) }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif

                            @php
                                $confPolicy = $confPolicy ?? app(\Modules\Frontdeskcrm\Services\CancellationPolicyService::class)->evaluate($booking);
                            @endphp
                            <div class="mb-4 p-3 bg-light rounded-3 border">
                                <h6 class="fw-bold text-dark mb-2"><i class="fas fa-file-contract me-2"></i>Cancellation terms</h6>
                                <p class="small text-muted mb-1">{{ $confPolicy['terms'] }}</p>
                                <p class="small text-muted mb-0">
                                    Free cancellation until <strong>{{ $confPolicy['cutoff_at']->format('D, d M Y \a\t H:i') }} (WAT)</strong>.
                                    Late cancellation and no-show: <strong>first night's room rate</strong>.
                                </p>
                            </div>

                            {{-- Email Controls (Hidden when Printing) --}}
                            <div class="d-print-none mt-5 pt-4 border-top">
                                <p class="text-muted small mb-2"><i class="fas fa-info-circle me-1"></i> Need a copy?</p>
                                <div class="d-flex gap-2">
                                    {{-- 1. Resend Email Button --}}
                                    <form action="{{ route('website.booking.resend') }}" method="POST" class="d-inline">
                                        @csrf
                                        <input type="hidden" name="booking_reference" value="{{ $booking->booking_reference }}">
                                        <button type="submit" class="btn btn-light btn-sm text-muted border">
                                            <i class="fas fa-envelope me-1"></i> Email Receipt
                                        </button>
                                    </form>

                                    {{-- 2. Print Button (THE NEW FEATURE) --}}
                                    <button onclick="window.print()" class="btn btn-dark btn-sm">
                                        <i class="fas fa-print me-1"></i> Print / Save PDF
                                    </button>
                                </div>
                            </div>
                        </div>

                        {{-- Footer for Print --}}
                        <div class="card-footer bg-light p-4 text-center border-top">
                            <small class="text-muted">
                                <strong>{{ setting('hotel_name', 'Hotel') }}</strong>
                                @if (setting('address'))
                                    &bull; {{ setting('address') }}
                                @endif
                                @if (setting('phone'))
                                    <br> {{ setting('phone') }}
                                @endif
                                @if (setting('email'))
                                    &bull; {{ setting('email') }}
                                @endif
                            </small>
                        </div>
                    </div>

                    {{-- Bottom Actions --}}
                    <div class="d-print-none mt-4 text-center">
                        <div class="d-flex justify-content-center gap-3 flex-wrap">
                            @php
                                $confPendingPayment = $booking->payment_status !== 'paid';
                                $confPolicy = app(\Modules\Frontdeskcrm\Services\CancellationPolicyService::class)->evaluate($booking);
                            @endphp
                            @if($confPendingPayment)
                                <form action="{{ route('website.booking.pay', $booking->booking_reference) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-success px-4 shadow-sm">
                                        <i class="fas fa-credit-card me-2"></i>{{ $booking->payment_status === 'partial' ? 'Pay Balance' : 'Complete Payment' }}
                                    </button>
                                </form>
                            @endif
                            <a href="{{ route('website.booking.pdf', $booking->booking_reference) }}" class="btn btn-outline-dark px-4">
                                <i class="fas fa-file-pdf me-2"></i>Download PDF
                            </a>
                            @auth
                                <a href="{{ route('guest.bookings') }}" class="btn btn-primary px-4 shadow-sm">
                                    <i class="fas fa-list me-2"></i>View My Bookings
                                </a>
                                <a href="{{ route('website.rooms.index') }}" class="btn btn-outline-primary px-4">
                                    <i class="fas fa-plus me-2"></i>Book Another Stay
                                </a>
                            @else
                                <a href="{{ route('website.rooms.index') }}" class="btn btn-primary px-4 shadow-sm">
                                    <i class="fas fa-plus me-2"></i>Book Another Stay
                                </a>
                                <a href="{{ route('website.home') }}" class="btn btn-outline-secondary px-4">
                                    <i class="fas fa-home me-2"></i>Return Home
                                </a>
                            @endauth
                        </div>
                        @guest
                            <p class="text-muted small mt-3 mb-0">
                                <i class="fas fa-user-plus me-1"></i> 
                                <a href="{{ route('register') }}" class="text-primary">Create an account</a> to manage your bookings easily
                            </p>
                        @endguest
                    </div>

                </div>
            </div>
        </div>
    </section>

    {{-- Print CSS --}}
    <style>
        @media print {
            body * { visibility: hidden; }
            #printableArea, #printableArea * { visibility: visible; }
            #printableArea { position: absolute; left: 0; top: 0; width: 100%; border: none !important; box-shadow: none !important; }
            .d-print-none { display: none !important; }
            .bg-light { background-color: white !important; }
        }
    </style>
@endsection