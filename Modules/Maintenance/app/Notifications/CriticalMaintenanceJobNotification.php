<?php

namespace Modules\Maintenance\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Modules\Maintenance\Models\MaintenanceLog;

class CriticalMaintenanceJobNotification extends Notification
{
    use Queueable;

    public function __construct(public MaintenanceLog $log) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return [
            'type' => 'maintenance.critical',
            'maintenance_log_id' => $this->log->id,
            'urgency' => $this->log->urgency,
            'status' => $this->log->status,
            'location' => $this->log->location,
            'message' => 'Critical maintenance job: '.$this->log->nature_of_complaint,
            'url' => route('maintenance.show', $this->log->id),
        ];
    }
}
