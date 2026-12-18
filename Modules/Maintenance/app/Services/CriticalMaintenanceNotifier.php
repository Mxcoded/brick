<?php

namespace Modules\Maintenance\Services;

use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Modules\Maintenance\Mail\CriticalMaintenanceJobMail;
use Modules\Maintenance\Models\MaintenanceLog;
use Modules\Maintenance\Notifications\CriticalMaintenanceJobNotification;

class CriticalMaintenanceNotifier
{
    public function notify(MaintenanceLog $log, ?User $actor = null): void
    {
        $log = $log->fresh(['assignee', 'roomUnit', 'jobLocations.location']);
        $emails = $this->recipientEmails();

        if ($emails !== []) {
            try {
                Mail::to($emails)->send(new CriticalMaintenanceJobMail($log, $actor));
            } catch (\Throwable $e) {
                Log::error('Critical maintenance notification email failed', [
                    'log_id' => $log->id,
                    'recipients' => $emails,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $users = User::query()
            ->whereIn('email', $emails)
            ->where('status', User::STATUS_ACTIVE)
            ->get();

        foreach ($users as $user) {
            try {
                $user->notifyNow(new CriticalMaintenanceJobNotification($log));
            } catch (\Throwable $e) {
                Log::error('Critical maintenance in-app notification failed', [
                    'log_id' => $log->id,
                    'user_id' => $user->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        if ($emails === [] && $users->isEmpty()) {
            Log::warning('No Critical maintenance notification recipients configured', ['log_id' => $log->id]);
        }
    }

    /**
     * @return array<int, string>
     */
    public function recipientEmails(): array
    {
        $configured = array_filter([
            trim((string) setting('maintenance_head_email')),
            trim((string) setting('maintenance_gm_email')),
        ]);

        if ($configured === []) {
            $configured = config('mail.maintenance_recipients', []);
        }

        return array_values(array_unique(array_filter(
            array_map('trim', is_array($configured) ? $configured : [$configured]),
            fn ($email) => filter_var($email, FILTER_VALIDATE_EMAIL)
        )));
    }
}
