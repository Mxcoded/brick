<?php

namespace Modules\Banquet\Services;

use App\Models\User;
use Modules\Banquet\Models\BanquetOrder;
use Modules\Banquet\Models\BanquetPricingRecalculation;

class BanquetPricingService
{
    public const VERSION = 'vat_v1';

    public function calculate(BanquetOrder $order, array $options = []): array
    {
        $order->loadMissing(['eventDays.menuItems']);

        $vatEnabled = (bool) ($options['vat_enabled'] ?? setting('vat_enabled', true));
        $vatRate = (float) ($options['vat_rate'] ?? $order->vat_rate ?? setting('vat_rate', 7.5));
        $pricesIncludeTax = (bool) ($options['prices_include_tax'] ?? $order->prices_include_tax ?? setting('prices_include_tax', false));
        $serviceEnabled = (bool) ($options['service_charge_enabled'] ?? $order->service_charge_enabled ?? setting('service_charge_enabled_default', false));
        $serviceRate = (float) ($options['service_charge_rate'] ?? $order->service_charge_rate ?? setting('service_charge_rate', 10));
        $serviceTaxable = (bool) ($options['service_charge_taxable'] ?? $order->service_charge_taxable ?? setting('service_charge_taxable', true));
        $discount = round(max(0, (float) ($options['discount_amount'] ?? $order->discount_amount ?? 0)), 2);

        $lines = [];
        $subtotal = 0.0;
        $taxableNet = 0.0;
        $embeddedVat = 0.0;

        foreach ($order->eventDays as $day) {
            foreach ($day->menuItems as $item) {
                $gross = round((float) $item->quantity * (float) $item->unit_price, 2);
                $applicable = (bool) ($item->vat_applicable ?? true) && $vatEnabled;
                $net = $gross;
                $tax = 0.0;
                if ($pricesIncludeTax && $applicable && $vatRate > 0) {
                    $net = round($gross / (1 + ($vatRate / 100)), 2);
                    $tax = round($gross - $net, 2);
                }

                $lines[] = [
                    'id' => $item->id,
                    'day_id' => $day->id,
                    'meal_type' => $item->meal_type,
                    'description' => implode(', ', $item->menu_items ?? []),
                    'quantity' => (int) $item->quantity,
                    'unit_price' => (float) $item->unit_price,
                    'gross' => $gross,
                    'net' => $net,
                    'tax' => $tax,
                    'vat_applicable' => $applicable,
                ];

                $subtotal += $net;
                $embeddedVat += $tax;
                if ($applicable) {
                    $taxableNet += $net;
                }
            }
        }

        $hallGross = round((float) ($order->hall_rental_fees ?? 0), 2);
        $hallApplicable = (bool) ($order->hall_rental_vat_applicable ?? true) && $vatEnabled;
        $hallNet = $hallGross;
        $hallTax = 0.0;
        if ($pricesIncludeTax && $hallApplicable && $vatRate > 0) {
            $hallNet = round($hallGross / (1 + ($vatRate / 100)), 2);
            $hallTax = round($hallGross - $hallNet, 2);
        }
        $subtotal += $hallNet;
        $embeddedVat += $hallTax;
        if ($hallApplicable) {
            $taxableNet += $hallNet;
        }

        $subtotal = round($subtotal, 2);
        $taxableNet = round($taxableNet, 2);
        $discount = min($discount, $subtotal);
        $discountRatio = $subtotal > 0 ? $discount / $subtotal : 0;
        $taxableDiscount = round($taxableNet * $discountRatio, 2);
        $taxableAfterDiscount = round(max(0, $taxableNet - $taxableDiscount), 2);
        $netAfterDiscount = round($subtotal - $discount, 2);

        $serviceCharge = $serviceEnabled ? round($netAfterDiscount * ($serviceRate / 100), 2) : 0.0;
        $serviceTaxableAmount = $serviceEnabled && $serviceTaxable ? $serviceCharge : 0.0;

        if (! $vatEnabled) {
            $vatAmount = 0.0;
        } elseif ($pricesIncludeTax) {
            $vatAmount = round($taxableAfterDiscount * ($vatRate / 100), 2)
                + round($serviceTaxableAmount * ($vatRate / 100), 2);
        } else {
            $vatAmount = round(($taxableAfterDiscount + $serviceTaxableAmount) * ($vatRate / 100), 2);
        }

        $grandTotal = round($netAfterDiscount + $serviceCharge + $vatAmount, 2);

        return [
            'lines' => $lines,
            'subtotal' => $subtotal,
            'taxable_subtotal' => $taxableAfterDiscount,
            'discount_amount' => $discount,
            'service_charge_enabled' => $serviceEnabled,
            'service_charge_rate' => $serviceRate,
            'service_charge_taxable' => $serviceTaxable,
            'service_charge_amount' => $serviceCharge,
            'vat_rate' => $vatRate,
            'vat_enabled' => $vatEnabled,
            'prices_include_tax' => $pricesIncludeTax,
            'vat_amount' => $vatAmount,
            'embedded_vat' => round($embeddedVat, 2),
            'grand_total' => $grandTotal,
        ];
    }

    public function apply(BanquetOrder $order, array $options = [], ?User $user = null, bool $audit = false, ?string $reason = null): array
    {
        $old = $this->snapshot($order);
        $result = $this->calculate($order, $options);

        $order->update([
            'service_charge_enabled' => $result['service_charge_enabled'],
            'service_charge_rate' => $result['service_charge_rate'],
            'service_charge_taxable' => $result['service_charge_taxable'],
            'vat_rate' => $result['vat_rate'],
            'prices_include_tax' => $result['prices_include_tax'],
            'subtotal' => $result['subtotal'],
            'discount_amount' => $result['discount_amount'],
            'service_charge_amount' => $result['service_charge_amount'],
            'vat_amount' => $result['vat_amount'],
            'grand_total' => $result['grand_total'],
            'taxable_subtotal' => $result['taxable_subtotal'],
            'total_revenue' => $result['grand_total'],
            'pricing_version' => self::VERSION,
            'tax_calculated_at' => now(),
        ]);

        if ($audit) {
            $order->update(['recalculated_at' => now(), 'recalculated_by' => $user?->id]);
            BanquetPricingRecalculation::create([
                'banquet_order_id' => $order->id,
                'recalculated_by' => $user?->id,
                'old_values' => $old,
                'new_values' => $this->snapshot($order->fresh()),
                'reason' => $reason,
            ]);
        }

        return $result;
    }

    public function snapshot(BanquetOrder $order): array
    {
        return [
            'subtotal' => (float) ($order->subtotal ?? $order->total_revenue),
            'discount_amount' => (float) ($order->discount_amount ?? 0),
            'service_charge_amount' => (float) ($order->service_charge_amount ?? 0),
            'vat_amount' => (float) ($order->vat_amount ?? 0),
            'grand_total' => (float) ($order->grand_total ?? $order->total_revenue),
            'total_revenue' => (float) $order->total_revenue,
        ];
    }
}
