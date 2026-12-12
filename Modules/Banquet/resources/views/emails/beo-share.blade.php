@php
    $ackUrl = route('banquet.beo.acknowledge.show', $share->acknowledgement_token);
    $hotel = setting('hotel_name', 'Hotel');
@endphp
<!DOCTYPE html>
<html lang="en">
<body style="font-family: Arial, sans-serif; color:#333; font-size:14px; line-height:1.6;">
    <p>Dear {{ $share->department_name }},</p>

    <p>
        Please find attached the Banquet Event Order for
        <strong>{{ $revision->order->order_id }}</strong>,
        revision <strong>{{ $revision->revision_no }}</strong>.
    </p>

    <p>
        Event: {{ $revision->order->contact_person_name }}<br>
        Venue: {{ $revision->snapshot['top']['venue_rooms'] ?? '—' }}<br>
        Date: {{ $revision->snapshot['top']['event_day_date'] ?? '—' }}
    </p>

    <p>
        Please review the instructions for your department and acknowledge receipt:
        <br>
        <a href="{{ $ackUrl }}">{{ $ackUrl }}</a>
    </p>

    <p>Thank you,<br>{{ $hotel }} Banquet Team</p>
</body>
</html>
