<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><title>Enquiry Received</title></head>
<body style="margin:0;padding:24px;background:#f5f5f2;font-family:Arial,sans-serif;color:#1f2933;">
    @php
        $whatsapp = preg_replace('/\D+/', '', (string) (setting('events_enquiry_whatsapp') ?: setting('phone', '')));
    @endphp
    <div style="max-width:620px;margin:0 auto;background:#ffffff;border-top:4px solid {{ setting('theme_color', '#A67C2E') }};padding:28px;">
        <h1 style="font-size:22px;margin:0 0 4px;">Thank you, {{ $enquiry->name }}</h1>
        <p style="color:#667085;margin:0 0 18px;">We received your event enquiry.</p>

        <p style="font-size:16px;margin:0 0 18px;">
            Your reference is <strong style="color:{{ setting('theme_color', '#A67C2E') }};">{{ $enquiry->reference }}</strong>.
        </p>

        <table style="width:100%;border-collapse:collapse;font-size:14px;">
            <tr><td style="padding:7px 0;color:#667085;width:35%;">Event type</td><td style="padding:7px 0;">{{ $enquiry->event_type }}</td></tr>
            <tr><td style="padding:7px 0;color:#667085;">Event start date</td><td style="padding:7px 0;">{{ $enquiry->event_date?->format('l, F d, Y') }}</td></tr>
            <tr>
                <td style="padding:7px 0;color:#667085;">Event end date</td>
                <td style="padding:7px 0;">
                    {{ ($enquiry->event_end_date ?? $enquiry->event_date)?->format('l, F d, Y') }}
                    @if ($enquiry->event_date && ($enquiry->event_end_date ?? $enquiry->event_date)->isSameDay($enquiry->event_date))
                        <span style="color:#667085;">(single-day event)</span>
                    @endif
                </td>
            </tr>
            <tr><td style="padding:7px 0;color:#667085;">Guests</td><td style="padding:7px 0;">{{ $enquiry->guest_count }}</td></tr>
            <tr><td style="padding:7px 0;color:#667085;">Venue / branch</td><td style="padding:7px 0;">{{ $enquiry->venue_interest ?: 'To be confirmed' }}</td></tr>
        </table>

        <p style="margin:20px 0 0;">
            Our team typically responds within <strong>{{ setting('events_enquiry_response_time', '24 hours on business days') }}</strong>.
        </p>

        <p style="margin:16px 0 0;">
            @if (setting('phone'))
                Phone: <a href="tel:{{ preg_replace('/[^+0-9]/', '', setting('phone')) }}">{{ setting('phone') }}</a>
            @endif
            @if ($whatsapp)
                &nbsp;|&nbsp; <a href="https://wa.me/{{ $whatsapp }}">Chat on WhatsApp</a>
            @endif
        </p>

        <p style="margin:22px 0 0;color:#667085;font-size:12px;">
            {{ setting('hotel_name', 'Hotel') }}
            @if (setting('address')) &middot; {{ setting('address') }} @endif
            @if (setting('email')) &middot; {{ setting('email') }} @endif
        </p>
    </div>
</body>
</html>
