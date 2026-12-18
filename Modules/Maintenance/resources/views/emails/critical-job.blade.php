<!DOCTYPE html>
<html lang="en">
<body style="font-family: Arial, sans-serif; color:#333; font-size:14px; line-height:1.6;">
    <h2 style="color:#b42318;">Critical Maintenance Job</h2>
    <p>A maintenance job has been created or escalated to <strong>Critical</strong> and must be dealt with immediately.</p>

    <p>
        <strong>Job:</strong> #{{ $log->id }} &mdash; {{ $log->nature_of_complaint }}<br>
        <strong>Urgency:</strong> {{ $log->urgencyLabel() }}<br>
        <strong>Status:</strong> {{ $log->statusLabel() }}<br>
        <strong>Branch:</strong> {{ \Modules\Maintenance\Models\MaintenanceLocation::branchLabel($log->branch) }}<br>
        <strong>Location:</strong> {{ $log->locationDisplay() }}<br>
        <strong>Assigned to:</strong> {{ $log->assignee?->name ?? 'Unassigned' }}<br>
        <strong>Department:</strong> {{ $log->department }}<br>
        <strong>Reported:</strong> {{ $log->complaint_datetime?->format('d M Y H:i') }}<br>
        @if ($log->expected_completion_date)
            <strong>Expected completion:</strong> {{ $log->expected_completion_date->format('d M Y') }}<br>
        @endif
        @if ($log->affects_room_availability && $log->roomUnit)
            <strong>Room / unit affected:</strong> {{ $log->roomUnit->room_number }}<br>
        @endif
    </p>

    <p>
        <a href="{{ route('maintenance.show', $log->id) }}">Open maintenance job</a>
    </p>

    <p style="color:#667085;font-size:12px;">
        @if ($actor)
            Raised by {{ $actor->name }} &middot;
        @endif
        {{ setting('hotel_name', 'Hotel') }} Maintenance
    </p>
</body>
</html>
