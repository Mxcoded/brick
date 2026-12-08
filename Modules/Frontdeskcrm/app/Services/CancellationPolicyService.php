<?php

namespace Modules\Frontdeskcrm\Services;

use Carbon\Carbon;
use Modules\Frontdeskcrm\Models\Registration;
use Modules\Website\Models\Booking;

class CancellationPolicyService
{
    public const TYPE_STANDARD = 'standard';

    public const TYPE_NON_REFUNDABLE = 'non_refundable';

    public const TYPE_CORPORATE = 'corporate';

    public const TYPE_PROMOTIONAL = 'promotional';

    public const RULE_STANDARD = 'standard';

    public const RULE_FIRST_NIGHT = 'first_night';

    public const RULE_PREPAID = 'prepaid';

    public const RULE_NONE = 'none';

    public const CHARGE_NONE = 'none';

    public const CHARGE_FIRST_NIGHT = 'first_night';

    public const CHARGE_PREPAID = 'prepaid';

    public function __construct(private RateCalculator $rateCalculator) {}

    /**
     * @return array{
     *     cancellation_type: string,
     *     charge_rule: string,
     *     charge_type: string,
     *     charge_amount: float,
     *     is_free: bool,
     *     within_window: bool,
     *     cutoff_at: Carbon,
     *     check_in_at: Carbon,
     *     cutoff_hours: int,
     *     cutoff_mode: string,
     *     first_night_amount: float,
     *     prepaid_amount: float,
     *     nights: int,
     *     terms: string
     * }
     */
    public function evaluate(Booking|Registration $reservation, ?Carbon $at = null): array
    {
        $now = ($at ?: now())->copy()->timezone('Africa/Lagos');
        $cancellationType = $reservation->cancellation_type ?: self::TYPE_STANDARD;
        $chargeRule = $reservation->cancellation_charge_rule ?: $this->defaultRule($cancellationType);
        $cutoffHours = (int) ($reservation->cancellation_cutoff_hours
            ?? setting('cancellation_cutoff_hours', 48));
        $cutoffMode = (string) setting('cancellation_cutoff_mode', 'hours_before_check_in');

        $checkInAt = $this->checkInAt($reservation);
        $checkOutAt = $this->checkOutAt($reservation);

        $cutoffAt = in_array($cutoffMode, ['midnight', 'midnight_before_check_in'], true)
            ? $checkInAt->copy()->startOfDay()
            : $checkInAt->copy()->subHours(max(0, $cutoffHours));

        $isFree = $cancellationType === self::TYPE_NON_REFUNDABLE
            ? false
            : $now->lte($cutoffAt);
        $firstNight = $this->firstNightAmount($reservation);
        $prepaid = $this->prepaidAmount($reservation);

        [$chargeType, $chargeAmount] = $this->chargeFor($chargeRule, $isFree, $firstNight, $prepaid);

        return [
            'cancellation_type' => $cancellationType,
            'charge_rule' => $chargeRule,
            'charge_type' => $chargeType,
            'charge_amount' => $chargeAmount,
            'is_free' => $isFree,
            'within_window' => ! $isFree,
            'cutoff_at' => $cutoffAt,
            'check_in_at' => $checkInAt,
            'check_out_at' => $checkOutAt,
            'cutoff_hours' => $cutoffHours,
            'cutoff_mode' => $cutoffMode,
            'first_night_amount' => $firstNight,
            'prepaid_amount' => $prepaid,
            'nights' => $this->nights($reservation),
            'terms' => $this->terms($reservation, $cancellationType, $cutoffAt),
        ];
    }

    public function firstNightAmount(Booking|Registration $reservation): float
    {
        if ($reservation instanceof Registration) {
            $rateCode = $reservation->rateCode;
            if ($rateCode && $reservation->check_in) {
                return (float) $this->rateCalculator->calculate(
                    $rateCode,
                    $reservation->check_in->copy()->startOfDay(),
                    $reservation->guestType,
                    $reservation->room_type_id,
                );
            }

            return (float) ($reservation->room_rate ?? 0);
        }

        $rateCode = $reservation->rateCode;
        if ($rateCode && $reservation->check_in_date) {
            return (float) $this->rateCalculator->calculate(
                $rateCode,
                $reservation->check_in_date->copy()->startOfDay(),
            );
        }

        $nights = $this->nights($reservation);
        $addonTotal = (float) $reservation->addons()->sum('booking_addon.total');
        $accommodation = max(0, (float) $reservation->total_amount - $addonTotal);

        return $nights > 0 ? round($accommodation / $nights, 2) : 0.0;
    }

    public function prepaidAmount(Booking|Registration $reservation): float
    {
        if ($reservation instanceof Registration) {
            return (float) $reservation->total_paid;
        }

        return (float) ($reservation->amount_paid ?? 0);
    }

    public function remainingNightsAmount(Registration $registration, ?Carbon $asOf = null): float
    {
        if (! $registration->check_in || ! $registration->check_out) {
            return 0.0;
        }

        $from = ($asOf ?: now())->copy()->timezone('Africa/Lagos')->startOfDay();
        $checkOut = $registration->check_out->copy()->startOfDay();

        if ($from->gte($checkOut)) {
            return 0.0;
        }

        $rateCode = $registration->rateCode;
        if ($rateCode) {
            $calculation = $this->rateCalculator->calculateForStay(
                $rateCode,
                $from,
                $checkOut,
                $registration->guestType,
                $registration->room_type_id,
            );

            return (float) $calculation['total'];
        }

        $remainingNights = (int) $from->diffInDays($checkOut);

        return round((float) ($registration->room_rate ?? 0) * $remainingNights, 2);
    }

    public function nights(Booking|Registration $reservation): int
    {
        $in = $reservation instanceof Registration ? $reservation->check_in : $reservation->check_in_date;
        $out = $reservation instanceof Registration ? $reservation->check_out : $reservation->check_out_date;

        if (! $in || ! $out) {
            return 1;
        }

        return max(1, (int) $in->copy()->startOfDay()->diffInDays($out->copy()->startOfDay()));
    }

    public function defaultRule(string $cancellationType): string
    {
        return $cancellationType === self::TYPE_NON_REFUNDABLE
            ? self::RULE_PREPAID
            : self::RULE_STANDARD;
    }

    public function terms(Booking|Registration $reservation, ?string $type = null, ?Carbon $cutoff = null): string
    {
        if (filled($reservation->cancellation_terms)) {
            return (string) $reservation->cancellation_terms;
        }

        $type = $type ?: ($reservation->cancellation_type ?: self::TYPE_STANDARD);
        $cutoff = $cutoff ?: $this->evaluate($reservation)['cutoff_at'];
        $cutoffLabel = $cutoff->copy()->timezone('Africa/Lagos')->format('D, d M Y \a\t H:i').' (WAT)';

        $standard = (string) setting(
            'cancellation_standard_terms',
            'Free cancellation until the cut-off. Late cancellation and no-show are charged the first night\'s room rate.'
        );

        return match ($type) {
            self::TYPE_NON_REFUNDABLE => 'Non-refundable rate. The full prepaid amount is retained if the reservation is cancelled or the guest does not arrive. Cut-off: '.$cutoffLabel.'.',
            self::TYPE_CORPORATE => 'Corporate negotiated rate. Cancellation terms follow the agreed corporate contract. Standard cut-off: '.$cutoffLabel.'.',
            self::TYPE_PROMOTIONAL => 'Promotional rate. Cancellation terms follow the promotion conditions shown at booking. Standard cut-off: '.$cutoffLabel.'.',
            default => $standard.' Cut-off: '.$cutoffLabel.'.',
        };
    }

    public function checkInAt(Booking|Registration $reservation): Carbon
    {
        $date = $reservation instanceof Registration ? $reservation->check_in : $reservation->check_in_date;
        $date = $date ? $date->copy()->timezone('Africa/Lagos')->startOfDay() : now('Africa/Lagos')->startOfDay();
        [$hour, $minute] = $this->checkInTimeParts();

        return $date->setTime($hour, $minute);
    }

    public function checkOutAt(Booking|Registration $reservation): Carbon
    {
        $date = $reservation instanceof Registration ? $reservation->check_out : $reservation->check_out_date;
        $date = $date ? $date->copy()->timezone('Africa/Lagos')->startOfDay() : now('Africa/Lagos')->startOfDay();
        [$hour, $minute] = $this->timeParts((string) setting('check_out_time', '12:00'), 12, 0);

        return $date->setTime($hour, $minute);
    }

    /**
     * @return array{0: string, 1: float}
     */
    private function chargeFor(string $rule, bool $isFree, float $firstNight, float $prepaid): array
    {
        if ($isFree) {
            return [self::CHARGE_NONE, 0.0];
        }

        return match ($rule) {
            self::RULE_NONE => [self::CHARGE_NONE, 0.0],
            self::RULE_PREPAID => [self::CHARGE_PREPAID, round($prepaid, 2)],
            self::RULE_FIRST_NIGHT => [self::CHARGE_FIRST_NIGHT, round($firstNight, 2)],
            default => [self::CHARGE_FIRST_NIGHT, round($firstNight, 2)],
        };
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function checkInTimeParts(): array
    {
        return $this->timeParts((string) setting('check_in_time', '15:00'), 15, 0);
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function timeParts(string $value, int $defaultHour, int $defaultMinute): array
    {
        if (preg_match('/^(\d{1,2}):(\d{2})/', trim($value), $matches)) {
            return [min(23, (int) $matches[1]), min(59, (int) $matches[2])];
        }

        return [$defaultHour, $defaultMinute];
    }
}
