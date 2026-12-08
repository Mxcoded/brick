<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Booking Confirmation {{ $booking->booking_reference }}</title>
    <style>
        @page { margin: 32px 36px; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11px; color: #1f2937; line-height: 1.45; }
        h1 { font-size: 24px; margin: 0 0 4px; }
        h2 { font-size: 13px; color: #a67c2e; border-bottom: 1px solid #d9d4c7; padding-bottom: 4px; margin: 20px 0 8px; }
        .brand { font-size: 12px; font-weight: bold; color: #a67c2e; letter-spacing: .4px; }
        .muted { color: #6b7280; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 6px 7px; border: 1px solid #e5e7eb; vertical-align: top; }
        td.label { width: 34%; background: #f8f7f3; font-weight: bold; }
        .total { font-size: 16px; font-weight: bold; }
        .terms { background: #f8fafc; border: 1px solid #e2e8f0; padding: 10px 12px; }
        .footer { position: fixed; bottom: 12px; left: 36px; right: 36px; text-align: center; font-size: 8px; color: #9ca3af; border-top: 1px solid #e5e7eb; padding-top: 5px; }
    </style>
</head>
<body>
    <div class="brand">{{ setting('hotel_name', 'Hotel') }}</div>
    <h1>Booking Confirmation</h1>
    <p class="muted">Reference: {{ $booking->booking_reference }} · Issued {{ now('Africa/Lagos')->format('d M Y, H:i') }} (WAT)</p>

    <h2>Guest & stay</h2>
    <table>
        <tr><td class="label">Guest</td><td>{{ $booking->guest_name }}</td></tr>
        <tr><td class="label">Email</td><td>{{ $booking->guest_email }}</td></tr>
        <tr><td class="label">Phone</td><td>{{ $booking->guest_phone }}</td></tr>
        <tr><td class="label">Room</td><td>{{ optional($booking->roomType)->name ?? 'Room' }}</td></tr>
        <tr><td class="label">Check-in</td><td>{{ $booking->check_in_date->format('l, d F Y') }} from {{ setting('check_in_time', '15:00') }}</td></tr>
        <tr><td class="label">Check-out</td><td>{{ $booking->check_out_date->format('l, d F Y') }} by {{ setting('check_out_time', '12:00') }}</td></tr>
        <tr><td class="label">Guests</td><td>{{ $booking->adults }} adult(s), {{ $booking->children }} child(ren)</td></tr>
    </table>

    <h2>Payment & guarantee</h2>
    <table>
        <tr><td class="label">Total amount</td><td>₦{{ number_format($booking->total_amount, 2) }}</td></tr>
        <tr><td class="label">Amount paid</td><td>₦{{ number_format($booking->amount_paid ?? 0, 2) }}</td></tr>
        <tr><td class="label">Balance due</td><td class="total">₦{{ number_format(max(0, $booking->total_amount - ($booking->amount_paid ?? 0)), 2) }}</td></tr>
        <tr><td class="label">Payment status</td><td>{{ ucfirst($booking->payment_status) }}</td></tr>
        <tr><td class="label">Guarantee</td><td>{{ ucfirst(str_replace('_', ' ', $booking->guarantee_type ?? 'Not set')) }}</td></tr>
        <tr><td class="label">Guarantee deposit</td><td>₦{{ number_format($booking->deposit_amount ?? 0, 2) }}</td></tr>
    </table>

    <h2>Cancellation terms</h2>
    <div class="terms">
        <p style="margin:0 0 6px 0;">{{ $policy['terms'] }}</p>
        <p style="margin:0;">
            Free cancellation until <strong>{{ $policy['cutoff_at']->format('D, d M Y \a\t H:i') }} (WAT)</strong>.
            Late cancellation and no-show: <strong>first night's room rate</strong>.
        </p>
    </div>

    <div class="footer">
        {{ setting('hotel_name', 'Hotel') }} · {{ setting('address', '') }} · {{ setting('phone', '') }} · {{ setting('email', '') }}
    </div>
</body>
</html>
