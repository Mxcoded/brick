<?php

namespace Modules\Website\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Modules\Frontdeskcrm\Models\ReservationCancellation;
use Modules\Website\Models\Booking;
use Modules\Website\Models\RoomType;
use Modules\Website\Models\Settings;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class BookingCancellationFlowTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        Permission::firstOrCreate(['name' => 'access_website_dashboard', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'frontdesk.charges.approve', 'guard_name' => 'web']);

        foreach ([
            'check_in_time' => '15:00',
            'cancellation_cutoff_hours' => '48',
            'cancellation_cutoff_mode' => 'hours_before_check_in',
        ] as $key => $value) {
            Settings::updateOrCreate(['key' => $key, 'domain' => null], ['value' => $value, 'type' => 'string']);
        }
        flush_site_settings();
    }

    private function booking(): Booking
    {
        $roomType = RoomType::create([
            'name' => 'Cancel Room '.uniqid(),
            'slug' => 'cancel-room-'.uniqid(),
            'price' => 30000,
            'capacity' => 2,
            'is_active' => true,
        ]);

        return Booking::create([
            'booking_reference' => 'BK-CANCEL-'.uniqid(),
            'room_type_id' => $roomType->id,
            'guest_name' => 'Cancel Guest',
            'guest_email' => 'cancel@example.com',
            'guest_phone' => '08012345678',
            'check_in_date' => now('Africa/Lagos')->addDay(),
            'check_out_date' => now('Africa/Lagos')->addDays(3),
            'adults' => 1,
            'total_amount' => 60000,
            'amount_paid' => 0,
            'payment_status' => 'pending',
            'status' => 'pending',
            'payment_method' => 'paystack',
            'payment_plan' => 'deposit',
            'deposit_amount' => 30000,
            'cancellation_type' => 'standard',
            'cancellation_charge_rule' => 'standard',
        ]);
    }

    private function admin(): User
    {
        $user = User::factory()->create(['type' => 'staff', 'status' => 'active']);
        $user->givePermissionTo('access_website_dashboard');

        return $user;
    }

    #[Test]
    public function admin_sees_the_charge_before_confirming(): void
    {
        $booking = $this->booking();

        $this->actingAs($this->admin())
            ->get(route('website.admin.bookings.cancel.preview', $booking->id))
            ->assertOk()
            ->assertSee('Cancellation policy')
            ->assertSee('30,000.00')
            ->assertSee('Late cancellation');
    }

    #[Test]
    public function admin_cancellation_records_the_log_and_charge(): void
    {
        $booking = $this->booking();

        $this->actingAs($this->admin())
            ->post(route('website.admin.bookings.cancel', $booking->id), [
                'channel' => 'phone',
                'reason' => 'Guest called to cancel.',
                'waive' => 0,
            ])
            ->assertRedirect(route('website.admin.bookings.show', $booking->id));

        $booking->refresh();
        $this->assertSame('cancelled', $booking->status);
        $this->assertSame('phone', $booking->cancellation_channel);
        $this->assertSame(30000.0, (float) $booking->cancellation_charge_amount);

        $this->assertDatabaseHas('reservation_cancellations', [
            'booking_id' => $booking->id,
            'channel' => 'phone',
            'charge_type' => 'first_night',
            'charge_amount' => 30000,
        ]);
        $this->assertSame(1, ReservationCancellation::where('booking_id', $booking->id)->count());
    }
}
