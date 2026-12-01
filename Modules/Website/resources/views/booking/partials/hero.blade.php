<canvas id="confettiCanvas"></canvas>
<div class="booking-hero">
    <div class="container">
        <a href="{{ route('website.book') }}" class="text-white-50 small mb-2 d-inline-block text-decoration-none"
            style="transition: color 0.2s; color: var(--brand-gold);">
            <i class="fas fa-arrow-left me-1"></i>Back to Rooms
        </a>
        <h1><i class="fas fa-pen-alt me-2" style="color: var(--brand-gold);"></i>Complete Your Reservation</h1>
        <p class="mb-0">Fill in your details below to secure your stay at {{ setting('hotel_name', 'our hotel') }}</p>
    </div>
</div>
