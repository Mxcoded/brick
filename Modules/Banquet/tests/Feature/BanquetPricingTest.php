<?php

namespace Modules\Banquet\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Modules\Banquet\Models\BanquetOrder;
use Modules\Banquet\Models\BanquetOrderDay;
use Modules\Banquet\Models\BanquetOrderMenuItem;
use Modules\Banquet\Models\Customer;
use Modules\Banquet\Services\BanquetPricingService;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class BanquetPricingTest extends TestCase
{
    use DatabaseTransactions;

    private function order(array $overrides = []): BanquetOrder
    {
        $customer = Customer::create([
            'name' => 'Pricing Guest',
            'email' => 'pricing'.uniqid().'@example.com',
            'phone' => '080'.rand(10000000, 99999999),
        ]);

        $order = BanquetOrder::create(array_merge([
            'order_id' => 'PRICE-'.uniqid(),
            'preparation_date' => now()->toDateString(),
            'customer_id' => $customer->id,
            'contact_person_name' => 'Pricing Guest',
            'contact_person_phone' => '08012345678',
            'contact_person_email' => $customer->email,
            'status' => 'Confirmed',
            'hall_rental_fees' => 0,
            'total_revenue' => 0,
            'service_charge_enabled' => false,
            'service_charge_rate' => 10,
            'service_charge_taxable' => true,
            'vat_rate' => 7.5,
            'prices_include_tax' => false,
            'hall_rental_vat_applicable' => true,
            'discount_amount' => 0,
        ], $overrides));

        $day = BanquetOrderDay::create([
            'banquet_order_id' => $order->id,
            'event_date' => now()->addDays(5)->toDateString(),
            'event_description' => 'Pricing test',
            'guest_count' => 1,
            'event_status' => 'Confirmed',
            'event_type' => 'Meeting',
            'room' => 'Test Hall',
            'setup_style' => 'Theater',
            'start_time' => '09:00',
            'end_time' => '17:00',
        ]);

        return $order->setRelation('eventDays', collect([$day]));
    }

    private function addLine(BanquetOrder $order, float $quantity, float $unitPrice, bool $vat = true): void
    {
        BanquetOrderMenuItem::create([
            'banquet_order_day_id' => $order->eventDays->first()->id,
            'meal_type' => 'Lunch',
            'menu_items' => ['Test item'],
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'total_price' => round($quantity * $unitPrice, 2),
            'dietary_restrictions' => [],
            'vat_applicable' => $vat,
        ]);
    }

    #[Test]
    public function service_charge_off_and_vat_on(): void
    {
        $order = $this->order();
        $this->addLine($order, 2, 500);

        $result = app(BanquetPricingService::class)->calculate($order->fresh());

        $this->assertSame(1000.0, $result['subtotal']);
        $this->assertSame(0.0, $result['service_charge_amount']);
        $this->assertSame(75.0, $result['vat_amount']);
        $this->assertSame(1075.0, $result['grand_total']);
    }

    #[Test]
    public function service_charge_on_is_vatable(): void
    {
        $order = $this->order(['service_charge_enabled' => true]);
        $this->addLine($order, 2, 500);

        $result = app(BanquetPricingService::class)->calculate($order->fresh());

        $this->assertSame(100.0, $result['service_charge_amount']);
        $this->assertSame(82.5, $result['vat_amount']);
        $this->assertSame(1182.5, $result['grand_total']);
    }

    #[Test]
    public function service_charge_can_be_non_vatable(): void
    {
        $order = $this->order(['service_charge_enabled' => true]);
        $this->addLine($order, 2, 500);

        $result = app(BanquetPricingService::class)->calculate($order->fresh(), [
            'service_charge_taxable' => false,
        ]);

        $this->assertSame(100.0, $result['service_charge_amount']);
        $this->assertSame(75.0, $result['vat_amount']);
        $this->assertSame(1175.0, $result['grand_total']);
    }

    #[Test]
    public function exempt_lines_are_excluded_from_vat(): void
    {
        $order = $this->order();
        $this->addLine($order, 2, 500, true);
        $this->addLine($order, 1, 500, false);

        $result = app(BanquetPricingService::class)->calculate($order->fresh());

        $this->assertSame(1500.0, $result['subtotal']);
        $this->assertSame(75.0, $result['vat_amount']);
        $this->assertSame(1575.0, $result['grand_total']);
    }

    #[Test]
    public function discount_reduces_the_vat_base(): void
    {
        $order = $this->order(['discount_amount' => 100]);
        $this->addLine($order, 2, 500);

        $result = app(BanquetPricingService::class)->calculate($order->fresh());

        $this->assertSame(1000.0, $result['subtotal']);
        $this->assertSame(100.0, $result['discount_amount']);
        $this->assertSame(67.5, $result['vat_amount']);
        $this->assertSame(967.5, $result['grand_total']);
    }

    #[Test]
    public function tax_inclusive_prices_are_extracted_not_added(): void
    {
        $order = $this->order(['prices_include_tax' => true]);
        $this->addLine($order, 1, 1075);

        $result = app(BanquetPricingService::class)->calculate($order->fresh());

        $this->assertSame(1000.0, $result['subtotal']);
        $this->assertSame(75.0, $result['vat_amount']);
        $this->assertSame(1075.0, $result['grand_total']);
    }

    #[Test]
    public function tax_inclusive_prices_with_service_charge_reconcile(): void
    {
        $order = $this->order(['prices_include_tax' => true, 'service_charge_enabled' => true]);
        $this->addLine($order, 1, 1075);

        $result = app(BanquetPricingService::class)->calculate($order->fresh());

        $this->assertSame(1000.0, $result['subtotal']);
        $this->assertSame(100.0, $result['service_charge_amount']);
        $this->assertSame(82.5, $result['vat_amount']);
        $this->assertSame(1182.5, $result['grand_total']);
    }

    #[Test]
    public function rounding_is_consistent_at_line_and_total_level(): void
    {
        $order = $this->order();
        $this->addLine($order, 3, 10.01);

        $result = app(BanquetPricingService::class)->calculate($order->fresh());

        $this->assertSame(30.03, $result['subtotal']);
        $this->assertSame(2.25, $result['vat_amount']);
        $this->assertSame(32.28, $result['grand_total']);
        $this->assertSame(
            round($result['subtotal'] + $result['service_charge_amount'] + $result['vat_amount'], 2),
            $result['grand_total']
        );
    }

    #[Test]
    public function vat_can_be_disabled(): void
    {
        $order = $this->order(['service_charge_enabled' => true]);
        $this->addLine($order, 2, 500);

        $result = app(BanquetPricingService::class)->calculate($order->fresh(), ['vat_enabled' => false]);

        $this->assertSame(100.0, $result['service_charge_amount']);
        $this->assertSame(0.0, $result['vat_amount']);
        $this->assertSame(1100.0, $result['grand_total']);
    }

    #[Test]
    public function applying_pricing_stores_the_breakdown_and_audit_record(): void
    {
        $order = $this->order(['service_charge_enabled' => true]);
        $this->addLine($order, 2, 500);

        $result = app(BanquetPricingService::class)->apply($order->fresh(), [], null, true, 'Finance review');

        $order->refresh();
        $this->assertSame('vat_v1', $order->pricing_version);
        $this->assertSame(1182.5, (float) $order->grand_total);
        $this->assertSame(1182.5, (float) $order->total_revenue);
        $this->assertSame(100.0, (float) $order->service_charge_amount);
        $this->assertSame(82.5, (float) $order->vat_amount);
        $this->assertNotNull($order->tax_calculated_at);
        $this->assertDatabaseHas('banquet_pricing_recalculations', [
            'banquet_order_id' => $order->id,
            'reason' => 'Finance review',
        ]);
        $this->assertSame(1182.5, $result['grand_total']);
    }

    #[Test]
    public function invoice_and_event_views_show_the_tax_breakdown(): void
    {
        $order = $this->order(['service_charge_enabled' => true]);
        $this->addLine($order, 2, 500);
        app(BanquetPricingService::class)->apply($order->fresh(), [], null, true, 'Test');

        $order = $order->fresh(['eventDays.menuItems', 'payments', 'customer']);
        $html = view('banquet::pdf.invoice', compact('order'))->render();

        $this->assertStringContainsString('Service charge', $html);
        $this->assertStringContainsString('VAT', $html);
        $this->assertStringContainsString('1,182.50', $html);

        $quotation = view('banquet::pdf.quotation', compact('order'))->render();
        $this->assertStringContainsString('QUOTATION', $quotation);
        $this->assertStringContainsString('Service charge', $quotation);
        $this->assertStringContainsString('VAT', $quotation);
        $this->assertStringContainsString('1,182.50', $quotation);
    }

    #[Test]
    public function manager_can_recalculate_with_a_reason(): void
    {
        $order = $this->order(['service_charge_enabled' => true]);
        $this->addLine($order, 2, 500);
        $user = User::factory()->create(['type' => 'staff', 'status' => 'active']);
        Permission::firstOrCreate(['name' => 'access_banquet_dashboard', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'banquet.update', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'banquet.pricing.recalculate', 'guard_name' => 'web']);
        $user->givePermissionTo(['access_banquet_dashboard', 'banquet.update', 'banquet.pricing.recalculate']);

        $this->actingAs($user)
            ->post(route('banquet.orders.recalculate-pricing', $order->order_id), ['reason' => 'Finance instruction'])
            ->assertRedirect();

        $this->assertSame('vat_v1', $order->fresh()->pricing_version);
        $this->assertDatabaseHas('banquet_pricing_recalculations', [
            'banquet_order_id' => $order->id,
            'reason' => 'Finance instruction',
        ]);
    }
}
