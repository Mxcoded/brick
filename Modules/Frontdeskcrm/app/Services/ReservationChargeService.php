<?php

namespace Modules\Frontdeskcrm\Services;

use Modules\Frontdeskcrm\Models\Registration;
use Modules\Frontdeskcrm\Models\RegistrationCharge;

class ReservationChargeService
{
    public function __construct(private FolioService $folioService) {}

    public function post(
        Registration $registration,
        string $chargeType,
        float $amount,
        string $description,
        ?int $postedBy = null,
        ?string $chargeDate = null,
    ): ?RegistrationCharge {
        if ($amount <= 0) {
            return null;
        }

        $date = $chargeDate ?: now('Africa/Lagos')->toDateString();
        $folio = $this->folioService->ensureFolio($registration, $postedBy);

        $charge = RegistrationCharge::create([
            'registration_id' => $registration->id,
            'charge_type' => $chargeType,
            'description' => $description,
            'amount' => round($amount, 2),
            'charge_date' => $date,
            'folio_id' => $folio->id,
        ]);

        $this->folioService->postCharge($folio, [
            'charge_type' => $chargeType,
            'description' => $description,
            'amount' => round($amount, 2),
            'sourceable_type' => RegistrationCharge::class,
            'sourceable_id' => $charge->id,
            'post_date' => $date,
        ], $postedBy);

        return $charge;
    }

    public function postFirstNight(Registration $registration, string $reason, ?int $postedBy = null): ?RegistrationCharge
    {
        $amount = app(CancellationPolicyService::class)->firstNightAmount($registration);
        $reference = $registration->reservation_code
            ?? $registration->booking?->booking_reference
            ?? 'REG-'.$registration->id;
        $description = sprintf(
            '%s — first night %s — %s / %s (%s to %s)',
            ucfirst(str_replace('_', ' ', $reason)),
            number_format($amount, 2),
            $reference,
            $registration->full_name,
            $registration->check_in?->format('d M Y') ?? '—',
            $registration->check_out?->format('d M Y') ?? '—',
        );

        return $this->post($registration, $reason, $amount, $description, $postedBy);
    }

    public function postEarlyDeparture(Registration $registration, float $amount, ?int $postedBy = null): ?RegistrationCharge
    {
        $description = sprintf(
            'Early departure charge — remaining confirmed nights (%s to %s)',
            now('Africa/Lagos')->format('d M Y'),
            $registration->check_out?->format('d M Y') ?? '—',
        );

        return $this->post($registration, 'early_departure', $amount, $description, $postedBy);
    }
}
