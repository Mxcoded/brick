<?php

namespace Modules\Website\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Modules\Website\Models\Booking;
use Modules\Website\Models\RoomType;
use Modules\Website\Models\RoomUnit;
use Modules\Website\Models\Settings;
use Modules\Website\Services\DepositCalculator;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class GuaranteeDepositTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([ValidateCsrfToken::class]);

        foreach ([
            'deposit_rule_type' => 'one_night',
            'deposit_rule_value' => '',
            'check_in_time' => '15:00',
            'cancellation_cutoff_hours' => '48',
        ] as $key => $value) {
            Settings::updateOrCreate(['key' => $key, 'domain' => null], ['value' => $value, 'type' => 'string']);
        }
        flush_site_settings();

        Http::fake([
            'api.paystack.co/transaction/initialize' => Http::response([
                'status' => true,
                'data' => ['authorization_url' => 'https://checkout.paystack.com/deposit-test'],
            ], 200),
        ]);
    }

    private function roomType(float $price = 25000): RoomType
    {
        $roomType = RoomType::create([
            'name' => 'Guarantee Room '.uniqid(),
            'slug' => 'guarantee-room-'.uniqid(),
            'price' => $price,
            'capacity' => 2,
            'is_active' => true,
        ]);

        RoomUnit::create([
            'room_type_id' => $roomType->id,
            'room_number' => (string) rand(100, 999),
            'floor' => 1,
            'status' => 'available',
        ]);

        return $roomType;
    }

    private function payload(int $roomTypeId, string $plan = 'deposit'): array
    {
        return [
            'guest_name' => 'Deposit Guest',
            'guest_email' => 'deposit@example.com',
            'guest_phone' => '08012345678',
            'guest_gender' => 'male',
            'guest_address' => '1 Deposit Street',
            'guest_nationality' => 'Nigerian',
            'guest_id_type' => 'NIN',
            'guest_id_number' => '12345678901',
            'guest_dob' => '1990-01-01',
            'adults' => 1,
            'children' => 0,
            'payment_method' => 'paystack',
            'payment_plan' => $plan,
            'room_type_id' => $roomTypeId,
            'check_in_date' => now()->addDays(2)->format('Y-m-d'),
            'check_out_date' => now()->addDays(4)->format('Y-m-d'),
            'identity_consent' => '1',
            'policy_acknowledgement' => '1',
        ];
    }

    #[Test]
    public function deposit_calculator_supports_one_night_percentage_and_fixed_rules(): void
    {
        $calculator = app(DepositCalculator::class);

        Settings::where('key', 'deposit_rule_type')->update(['value' => 'one_night']);
        flush_site_settings();
        $this->assertSame(50000.0, $calculator->calculate(150000, 3, 50000));

        Settings::where('key', 'deposit_rule_type')->update(['value' => 'percentage']);
        Settings::where('key', 'deposit_rule_value')->update(['value' => '30']);
        flush_site_settings();
        $this->assertSame(45000.0, $calculator->calculate(150000, 3, 50000));

        Settings::where('key', 'deposit_rule_type')->update(['value' => 'fixed']);
        Settings::where('key', 'deposit_rule_value')->update(['value' => '20000']);
        flush_site_settings();
        $this->assertSame(20000.0, $calculator->calculate(150000, 3, 50000));
    }

    #[Test]
    public function public_booking_with_deposit_plan_charges_the_deposit_only(): void
    {
        $roomType = $this->roomType(25000);

        $response = $this->post(route('website.booking.store'), $this->payload($roomType->id, 'deposit'));
        $response->assertRedirect('https://checkout.paystack.com/deposit-test');

        $booking = Booking::where('guest_email', 'deposit@example.com')->firstOrFail();

        $this->assertSame('deposit', $booking->payment_plan);
        $this->assertSame(25000.0, (float) $booking->deposit_amount);
        $this->assertSame('deposit_paid', $booking->guarantee_type);
        $this->assertSame('pending', $booking->guarantee_status);
        $this->assertSame('pending', $booking->payment_status);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'api.paystack.co/transaction/initialize')
                && (int) $request['amount'] === 2500000;
        });
    }

    #[Test]
    public function public_booking_with_full_plan_charges_the_full_stay(): void
    {
        $roomType = $this->roomType(25000);

        $this->post(route('website.booking.store'), $this->payload($roomType->id, 'full'));

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'api.paystack.co/transaction/initialize')
                && (int) $request['amount'] === 5000000;
        });
    }

    #[Test]
    public function staff_can_generate_a_payment_link_for_a_booking(): void
    {
        $user = User::factory()->create(['type' => 'staff', 'status' => 'active']);
        $permission = Permission::firstOrCreate(['name' => 'website.bookings.update', 'guard_name' => 'web']);
        $user->givePermissionTo($permission);

        $booking = Booking::create([
            'booking_reference' => 'BK-PAYLINK-'.uniqid(),
            'room_type_id' => $this->roomType()->id,
            'guest_name' => 'Link Guest',
            'guest_email' => 'link@example.com',
            'guest_phone' => '08012345678',
            'check_in_date' => now()->addDays(2),
            'check_out_date' => now()->addDays(4),
            'adults' => 1,
            'total_amount' => 50000,
            'amount_paid' => 0,
            'payment_status' => 'pending',
            'status' => 'pending',
            'payment_plan' => 'deposit',
            'deposit_amount' => 25000,
            'guarantee_type' => 'payment_link_sent',
        ]);

        $this->actingAs($user)
            ->post(route('website.admin.bookings.payment-link', $booking->id))
            ->assertRedirect();

        $booking->refresh();
        $this->assertNotNull($booking->payment_link_token);

        $this->get(route('website.booking.pay-link', $booking->payment_link_token))
            ->assertOk()
            ->assertSee('25,000.00');
    }
}
