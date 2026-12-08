<?php

namespace Modules\Website\Services;

class DepositCalculator
{
    public const RULE_ONE_NIGHT = 'one_night';

    public const RULE_PERCENTAGE = 'percentage';

    public const RULE_FIXED = 'fixed';

    public function calculate(float $totalAmount, int $nights, ?float $firstNightAmount = null): float
    {
        $totalAmount = max(0, $totalAmount);
        if ($totalAmount <= 0) {
            return 0.0;
        }

        $rule = (string) setting('deposit_rule_type', self::RULE_ONE_NIGHT);
        $value = (float) setting('deposit_rule_value', 0);

        $deposit = match ($rule) {
            self::RULE_PERCENTAGE => $totalAmount * (max(0, min(100, $value)) / 100),
            self::RULE_FIXED => max(0, $value),
            default => $firstNightAmount ?? ($totalAmount / max(1, $nights)),
        };

        return round(min($totalAmount, max(0, $deposit)), 2);
    }

    public function label(): string
    {
        return match ((string) setting('deposit_rule_type', self::RULE_ONE_NIGHT)) {
            self::RULE_PERCENTAGE => 'Guarantee deposit ('.max(0, min(100, (float) setting('deposit_rule_value', 0))).'%)',
            self::RULE_FIXED => 'Guarantee deposit',
            default => 'One-night guarantee deposit',
        };
    }
}
