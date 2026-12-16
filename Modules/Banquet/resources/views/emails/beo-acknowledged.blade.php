<!DOCTYPE html>
<html lang="en">
<body style="font-family: Arial, sans-serif; color:#333; font-size:14px; line-height:1.6;">
    <p>A department has acknowledged the Banquet Event Order.</p>

    <p>
        <strong>Order:</strong> {{ $revision->order->order_id }}<br>
        <strong>Revision:</strong> {{ $revision->revision_no }}<br>
        <strong>Department:</strong> {{ $share->department_name }}<br>
        <strong>Recipient:</strong> {{ $share->email }}<br>
        <strong>Acknowledged by:</strong> {{ $share->acknowledged_name }}<br>
        <strong>Acknowledged at:</strong> {{ $share->acknowledged_at?->format('d M Y H:i') }}
    </p>

    <p>
        Event: {{ $revision->order->contact_person_name }}<br>
        Venue: {{ $revision->snapshot['top']['venue_rooms'] ?? '—' }}<br>
        Date: {{ $revision->snapshot['top']['event_day_date'] ?? '—' }}
    </p>

    @if ($revision->isFullyAcknowledged())
        <p><strong>All recipients have acknowledged this revision.</strong></p>
    @else
        <p>
            {{ $revision->acknowledgedSharesCount() }} of {{ $revision->sharesCount() }} recipients have acknowledged this revision.
        </p>
    @endif

    <p>
        <a href="{{ route('banquet.orders.beo.form', $revision->order->order_id) }}">Open BEO revision history</a>
    </p>

    <p>Thank you,<br>{{ setting('hotel_name', 'Hotel') }} Banquet Team</p>
</body>
</html>
