<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Event Enquiry {{ $enquiry->reference }}</title>
    <style>
        @page { margin: 30px 34px; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11px; color: #1f2933; line-height: 1.5; }
        .header { border-bottom: 3px solid #C8A165; padding-bottom: 14px; margin-bottom: 20px; }
        .header table { width: 100%; border-collapse: collapse; }
        .header td { vertical-align: middle; }
        .logo { max-height: 58px; max-width: 190px; }
        .brand { font-size: 21px; font-weight: bold; letter-spacing: 1px; color: #1a1a1a; }
        .muted { color: #667085; }
        .reference { text-align: right; font-size: 12px; }
        .reference strong { display: block; font-size: 17px; color: #9a742f; }
        h1 { font-size: 18px; margin: 0 0 4px; }
        h2 { font-size: 13px; text-transform: uppercase; letter-spacing: 0.6px; color: #9a742f; margin: 18px 0 8px; border-bottom: 1px solid #e5e7eb; padding-bottom: 4px; }
        table.details { width: 100%; border-collapse: collapse; }
        table.details td { padding: 5px 8px; border-bottom: 1px solid #f0f1f3; vertical-align: top; }
        table.details td.label { width: 30%; color: #667085; font-weight: bold; }
        .box { background: #f8f7f4; border-left: 3px solid #C8A165; padding: 10px 12px; margin-top: 8px; }
        .footer { margin-top: 28px; border-top: 1px solid #e5e7eb; padding-top: 10px; color: #667085; font-size: 9px; }
        .status { display: inline-block; background: #fef3c7; color: #92400e; padding: 3px 9px; border-radius: 10px; font-size: 9px; font-weight: bold; text-transform: uppercase; }
    </style>
</head>
<body>
    <div class="header">
        <table>
            <tr>
                <td>
                    @if ($logoDataUri)
                        <img src="{{ $logoDataUri }}" class="logo" alt="{{ setting('hotel_name', 'Hotel') }}">
                    @else
                        <div class="brand">{{ strtoupper(setting('hotel_name', 'HOTEL')) }}</div>
                    @endif
                </td>
                <td class="reference">
                    <span class="muted">Event enquiry</span>
                    <strong>{{ $enquiry->reference }}</strong>
                    <span class="status">{{ $enquiry->status }}</span>
                </td>
            </tr>
        </table>
    </div>

    <h1>Meeting &amp; Event Enquiry</h1>
    <p class="muted">
        Submitted {{ $enquiry->submitted_at?->timezone('Africa/Lagos')->format('l, F d, Y \a\t g:i A') ?? $enquiry->created_at->timezone('Africa/Lagos')->format('l, F d, Y \a\t g:i A') }} (Africa/Lagos)
        @if ($enquiry->consent_at)
            &bull; Privacy consent recorded {{ $enquiry->consent_at->timezone('Africa/Lagos')->format('M d, Y H:i') }}
        @endif
    </p>

    <h2>Contact</h2>
    <table class="details">
        <tr><td class="label">Name</td><td>{{ $enquiry->name }}</td></tr>
        <tr><td class="label">Email</td><td>{{ $enquiry->email }}</td></tr>
        <tr><td class="label">Phone</td><td>{{ $enquiry->phone }}</td></tr>
        <tr><td class="label">Company</td><td>{{ $enquiry->company ?: 'Not provided' }}</td></tr>
    </table>

    <h2>Event</h2>
    <table class="details">
        <tr><td class="label">Event type</td><td>{{ $enquiry->event_type }}</td></tr>
        <tr><td class="label">Event date</td><td>{{ $enquiry->event_date?->format('l, F d, Y') }}</td></tr>
        <tr><td class="label">Guest count</td><td>{{ $enquiry->guest_count }}</td></tr>
        <tr><td class="label">Time</td><td>{{ $enquiry->start_time ?: 'Not specified' }} @if ($enquiry->end_time) to {{ $enquiry->end_time }} @endif</td></tr>
        <tr><td class="label">Setup style</td><td>{{ $enquiry->setup_style ?: 'Not specified' }}</td></tr>
        <tr><td class="label">Venue interest</td><td>{{ $enquiry->venue_interest ?: 'Not specified' }}</td></tr>
        <tr><td class="label">Catering</td><td>{{ $enquiry->catering_option }}</td></tr>
        <tr><td class="label">Accommodation</td><td>{{ $enquiry->accommodation_required ? 'Required' : 'Not required' }}@if ($enquiry->accommodation_required && $enquiry->rooms_required) — {{ $enquiry->rooms_required }} room(s)@endif</td></tr>
        <tr><td class="label">Parking</td><td>{{ $enquiry->parking_required ? 'Required' : 'Not required' }}</td></tr>
        <tr><td class="label">Site inspection</td><td>{{ $enquiry->site_inspection_required ? 'Requested' : 'Not requested' }}</td></tr>
        <tr><td class="label">Heard about us</td><td>{{ $enquiry->hear_about_us ?: 'Not specified' }}</td></tr>
    </table>

    @if ($enquiry->special_requirements)
        <h2>Special requirements</h2>
        <div class="box">{{ $enquiry->special_requirements }}</div>
    @endif

    <div class="footer">
        {{ setting('hotel_name', 'Hotel') }}
        @if (setting('address')) &bull; {{ setting('address') }} @endif
        @if (setting('phone')) &bull; {{ setting('phone') }} @endif
        @if (setting('email')) &bull; {{ setting('email') }} @endif
        <br>Generated from the public event enquiry form.
    </div>
</body>
</html>
