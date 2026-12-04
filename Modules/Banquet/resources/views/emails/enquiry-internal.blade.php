<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><title>New Event Enquiry</title></head>
<body style="margin:0;padding:24px;background:#f5f5f2;font-family:Arial,sans-serif;color:#1f2933;">
    <div style="max-width:620px;margin:0 auto;background:#ffffff;border-top:4px solid #C8A165;padding:28px;">
        <h1 style="font-size:22px;margin:0 0 4px;">New Event Enquiry</h1>
        <p style="color:#667085;margin:0 0 18px;">{{ $enquiry->reference }} &middot; {{ $enquiry->status }}</p>

        <table style="width:100%;border-collapse:collapse;font-size:14px;">
            <tr><td style="padding:7px 0;color:#667085;width:35%;">Name</td><td style="padding:7px 0;">{{ $enquiry->name }}</td></tr>
            <tr><td style="padding:7px 0;color:#667085;">Email</td><td style="padding:7px 0;"><a href="mailto:{{ $enquiry->email }}">{{ $enquiry->email }}</a></td></tr>
            <tr><td style="padding:7px 0;color:#667085;">Phone</td><td style="padding:7px 0;">{{ $enquiry->phone }}</td></tr>
            <tr>
                <td style="padding:7px 0;color:#667085;">Event</td>
                <td style="padding:7px 0;">
                    {{ $enquiry->event_type }} on {{ $enquiry->event_date?->format('F d, Y') }}
                    @if ($enquiry->event_end_date && $enquiry->event_date && ! $enquiry->event_end_date->isSameDay($enquiry->event_date))
                        to {{ $enquiry->event_end_date->format('F d, Y') }}
                    @endif
                </td>
            </tr>
            <tr><td style="padding:7px 0;color:#667085;">Guests</td><td style="padding:7px 0;">{{ $enquiry->guest_count }}</td></tr>
            <tr><td style="padding:7px 0;color:#667085;">Catering</td><td style="padding:7px 0;">{{ $enquiry->catering_option }}</td></tr>
        </table>

        <p style="margin:22px 0 0;">
            <a href="{{ route('banquet.enquiries.show', $enquiry->id) }}" style="background:#C8A165;color:#ffffff;text-decoration:none;padding:10px 18px;border-radius:5px;display:inline-block;">Open enquiry in admin</a>
        </p>

        <p style="margin:22px 0 0;color:#667085;font-size:12px;">
            The completed enquiry is attached as both PDF and editable Word documents. Reply to this email to contact the enquirer directly.
        </p>
    </div>
</body>
</html>
