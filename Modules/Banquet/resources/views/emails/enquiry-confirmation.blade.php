<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><title>Enquiry Received</title></head>
<body style="margin:0;padding:24px;background:#f5f5f2;font-family:Arial,sans-serif;color:#1f2933;">
    <div style="max-width:620px;margin:0 auto;background:#ffffff;border-top:4px solid #C8A165;padding:28px;">
        <h1 style="font-size:22px;margin:0 0 4px;">Thank you, {{ $enquiry->name }}</h1>
        <p style="color:#667085;margin:0 0 18px;">We received your event enquiry.</p>

        <p style="font-size:16px;margin:0 0 18px;">
            Your reference is <strong style="color:#9a742f;">{{ $enquiry->reference }}</strong>.
        </p>

        <table style="width:100%;border-collapse:collapse;font-size:14px;">
            <tr><td style="padding:7px 0;color:#667085;width:35%;">Event type</td><td style="padding:7px 0;">{{ $enquiry->event_type }}</td></tr>
            <tr><td style="padding:7px 0;color:#667085;">Event date</td><td style="padding:7px 0;">{{ $enquiry->event_date?->format('F d, Y') }}</td></tr>
            <tr><td style="padding:7px 0;color:#667085;">Guests</td><td style="padding:7px 0;">{{ $enquiry->guest_count }}</td></tr>
        </table>

        <p style="margin:20px 0 0;">
            A member of {{ setting('hotel_name', 'our team') }} will contact you using the details you provided.
        </p>

        <p style="margin:22px 0 0;color:#667085;font-size:12px;">
            {{ setting('hotel_name', 'Hotel') }}
            @if (setting('phone')) &middot; {{ setting('phone') }} @endif
            @if (setting('email')) &middot; {{ setting('email') }} @endif
        </p>
    </div>
</body>
</html>
