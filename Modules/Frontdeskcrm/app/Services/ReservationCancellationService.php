<?php

namespace Modules\Frontdeskcrm\Services;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Frontdeskcrm\Models\Registration;
use Modules\Frontdeskcrm\Models\ReservationCancellation;
use Modules\Frontdeskcrm\Models\ReservationException;
use Modules\Website\Models\Booking;
use Modules\Website\Models\RoomUnit;

class ReservationCancellationService
{
    public function __construct(
        private CancellationPolicyService $policy,
        private ReservationChargeService $charges,
    ) {}

    public function cancel(
        Booking|Registration $reservation,
        array $data,
        ?User $actor = null,
    ): ReservationCancellation {
        $policy = $this->policy->evaluate($reservation);
        $waive = (bool) ($data['waive'] ?? false);
        $chargeAmount = (float) $policy['charge_amount'];
        $chargeType = $policy['charge_type'];
        $isException = false;
        $exceptionReason = null;
        $approver = null;

        if ($waive && $chargeAmount > 0) {
            $exceptionReason = trim((string) ($data['exception_reason'] ?? ''));
            if ($exceptionReason === '') {
                throw ValidationException::withMessages([
                    'exception_reason' => 'A written reason is required when waiving a cancellation charge.',
                ]);
            }

            $approver = $this->approver($data['approved_by'] ?? null);
            $isException = true;
            $chargeAmount = 0.0;
            $chargeType = CancellationPolicyService::CHARGE_NONE;
        }

        $channel = (string) ($data['channel'] ?? 'staff');
        $reason = trim((string) ($data['reason'] ?? ''));
        $now = now('Africa/Lagos');

        return DB::transaction(function () use (
            $reservation, $policy, $channel, $reason, $now, $actor,
            $chargeAmount, $chargeType, $isException, $exceptionReason, $approver
        ) {
            $registration = $reservation instanceof Registration
                ? $reservation
                : $reservation->registration;

            if ($chargeAmount > 0 && $registration) {
                $this->charges->post(
                    $registration,
                    'cancellation',
                    $chargeAmount,
                    sprintf(
                        'Cancellation charge — %s (%s to %s)',
                        $policy['charge_type'] === CancellationPolicyService::CHARGE_PREPAID
                            ? 'prepaid amount retained'
                            : 'first night',
                        $reservation instanceof Registration
                            ? ($registration->check_in?->format('d M Y') ?? '—')
                            : ($reservation->check_in_date?->format('d M Y') ?? '—'),
                        $reservation instanceof Registration
                            ? ($registration->check_out?->format('d M Y') ?? '—')
                            : ($reservation->check_out_date?->format('d M Y') ?? '—'),
                    ),
                    $actor?->id,
                );
            }

            if ($isException && $reservation instanceof Registration) {
                ReservationException::create([
                    'subject_type' => $reservation::class,
                    'subject_id' => $reservation->id,
                    'registration_id' => $reservation->id,
                    'booking_id' => $reservation->booking_id,
                    'exception_type' => 'cancellation_charge_waived',
                    'original_charge' => $policy['charge_amount'],
                    'approved_charge' => 0,
                    'reason' => $exceptionReason,
                    'approved_by' => $approver?->id,
                    'approved_at' => $now,
                    'metadata' => ['channel' => $channel, 'policy' => $this->serializablePolicy($policy)],
                ]);
            }

            if ($isException && $reservation instanceof Booking) {
                ReservationException::create([
                    'subject_type' => $reservation::class,
                    'subject_id' => $reservation->id,
                    'booking_id' => $reservation->id,
                    'registration_id' => $reservation->registration?->id,
                    'exception_type' => 'cancellation_charge_waived',
                    'original_charge' => $policy['charge_amount'],
                    'approved_charge' => 0,
                    'reason' => $exceptionReason,
                    'approved_by' => $approver?->id,
                    'approved_at' => $now,
                    'metadata' => ['channel' => $channel, 'policy' => $this->serializablePolicy($policy)],
                ]);
            }

            $attributes = [
                'cancelled_at' => $now,
                'cancelled_by' => $actor?->id,
                'cancellation_charge_amount' => $chargeAmount,
                'cancellation_charge_type' => $chargeType,
                'cancellation_reason' => $reason ?: null,
                'cancellation_channel' => $channel,
            ];

            if ($reservation instanceof Booking) {
                $reservation->update($attributes + ['status' => 'cancelled']);
            } else {
                $reservation->update($attributes + ['stay_status' => 'cancelled']);
                if ($reservation->room_unit_id) {
                    RoomUnit::where('id', $reservation->room_unit_id)->update(['status' => 'available']);
                }
            }

            $log = ReservationCancellation::create([
                'cancellable_type' => $reservation::class,
                'cancellable_id' => $reservation->id,
                'booking_id' => $reservation instanceof Booking ? $reservation->id : $reservation->booking_id,
                'registration_id' => $reservation instanceof Registration ? $reservation->id : $reservation->registration?->id,
                'cancelled_at' => $now,
                'timezone' => 'Africa/Lagos',
                'recorded_by' => $actor?->id,
                'channel' => $channel,
                'reason_type' => 'cancellation',
                'reason' => $reason ?: null,
                'cancellation_type' => $policy['cancellation_type'],
                'charge_rule' => $policy['charge_rule'],
                'charge_type' => $chargeType,
                'charge_amount' => $chargeAmount,
                'is_exception' => $isException,
                'exception_reason' => $exceptionReason,
                'approved_by' => $approver?->id,
                'approved_at' => $isException ? $now : null,
                'metadata' => [
                    'policy' => $this->serializablePolicy($policy),
                    'reservation' => [
                        'reference' => $reservation instanceof Booking
                            ? $reservation->booking_reference
                            : $reservation->reservation_code,
                        'guest' => $reservation instanceof Booking
                            ? $reservation->guest_name
                            : $reservation->full_name,
                    ],
                ],
            ]);

            if ($reservation instanceof Booking) {
                $reservation->sendNotification('Booking Cancelled');
            }

            return $log;
        });
    }

    public function markNoShow(
        Booking|Registration $reservation,
        string $contactNote,
        ?User $actor = null,
        string $channel = 'night_audit',
    ): ReservationCancellation {
        $contactNote = trim($contactNote);
        if ($contactNote === '') {
            throw ValidationException::withMessages([
                'contact_note' => 'Record the contact attempt before marking a no-show.',
            ]);
        }

        return DB::transaction(function () use ($reservation, $contactNote, $actor, $channel) {
            $registration = $reservation instanceof Registration
                ? $reservation
                : $this->ensureNoShowRegistration($reservation);

            $now = now('Africa/Lagos');
            $chargeAmount = $this->policy->firstNightAmount($registration);

            $registration->update([
                'stay_status' => 'no_show',
                'no_show_contact_note' => $contactNote,
                'no_show_contacted_at' => $now,
                'no_show_contacted_by' => $actor?->id,
                'no_show_charge_posted_at' => $chargeAmount > 0 ? $now : null,
            ]);

            if ($registration->room_unit_id) {
                RoomUnit::where('id', $registration->room_unit_id)->update(['status' => 'available']);
                $registration->update(['room_unit_id' => null]);
            }

            if ($chargeAmount > 0) {
                $this->charges->postFirstNight($registration, 'no_show', $actor?->id);
            }

            if ($reservation instanceof Booking) {
                $reservation->update(['status' => 'no_show']);
            } elseif ($registration->booking) {
                $registration->booking->update(['status' => 'no_show']);
            }

            $log = ReservationCancellation::create([
                'cancellable_type' => $registration::class,
                'cancellable_id' => $registration->id,
                'booking_id' => $registration->booking_id,
                'registration_id' => $registration->id,
                'cancelled_at' => $now,
                'timezone' => 'Africa/Lagos',
                'recorded_by' => $actor?->id,
                'channel' => $channel,
                'reason_type' => 'no_show',
                'reason' => $contactNote,
                'cancellation_type' => $registration->cancellation_type ?: CancellationPolicyService::TYPE_STANDARD,
                'charge_rule' => $registration->cancellation_charge_rule ?: CancellationPolicyService::RULE_FIRST_NIGHT,
                'charge_type' => CancellationPolicyService::CHARGE_FIRST_NIGHT,
                'charge_amount' => $chargeAmount,
                'metadata' => [
                    'reservation' => [
                        'reference' => $registration->reservation_code ?? $registration->booking?->booking_reference,
                        'guest' => $registration->full_name,
                    ],
                    'contact_note' => $contactNote,
                ],
            ]);

            return $log;
        });
    }

    private function ensureNoShowRegistration(Booking $booking): Registration
    {
        if ($booking->registration) {
            return $booking->registration;
        }

        $nights = $this->policy->nights($booking);
        $firstNight = $this->policy->firstNightAmount($booking);

        return Registration::create([
            'guest_id' => $booking->guest_profile_id,
            'booking_id' => $booking->id,
            'room_type_id' => $booking->room_type_id,
            'full_name' => $booking->guest_name,
            'email' => $booking->guest_email,
            'contact_number' => $booking->guest_phone,
            'check_in' => $booking->check_in_date,
            'check_out' => $booking->check_out_date,
            'no_of_nights' => $nights,
            'room_rate' => $firstNight,
            'total_amount' => $booking->total_amount,
            'stay_status' => 'no_show',
            'cancellation_type' => $booking->cancellation_type ?: CancellationPolicyService::TYPE_STANDARD,
            'cancellation_charge_rule' => $booking->cancellation_charge_rule ?: CancellationPolicyService::RULE_STANDARD,
            'cancellation_cutoff_hours' => $booking->cancellation_cutoff_hours,
            'cancellation_terms' => $booking->cancellation_terms,
            'guarantee_type' => $booking->guarantee_type,
            'guarantee_status' => $booking->guarantee_status,
            'guarantee_note' => $booking->guarantee_note,
            'deposit_amount' => $booking->deposit_amount,
        ]);
    }

    private function approver(mixed $approvedBy): User
    {
        $user = User::find($approvedBy);

        if (! $user) {
            throw ValidationException::withMessages([
                'approved_by' => 'Select the manager approving this exception.',
            ]);
        }

        if (! $user->can('frontdesk.charges.approve')) {
            throw ValidationException::withMessages([
                'approved_by' => 'The selected user is not authorised to approve charge exceptions.',
            ]);
        }

        return $user;
    }

    private function serializablePolicy(array $policy): array
    {
        return collect($policy)
            ->map(fn ($value) => $value instanceof Carbon ? $value->toIso8601String() : $value)
            ->all();
    }
}
