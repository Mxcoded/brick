<?php

namespace Modules\Frontdeskcrm\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Validation\ValidationException;
use Modules\Frontdeskcrm\Models\Guest;
use Modules\Frontdeskcrm\Models\Registration;
use Modules\Frontdeskcrm\Models\RegistrationCharge;
use Modules\Frontdeskcrm\Services\ReservationCancellationService;
use Modules\Website\Models\Booking;
use Modules\Website\Models\RoomType;
use Modules\Website\Models\RoomUnit;
use Modules\Website\Models\Settings;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class NoShowAndEarlyDepartureTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([ValidateCsrfToken::class]);

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        Permission::firstOrCreate(['name' => 'access_frontdesk_dashboard', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'frontdesk.charges.approve', 'guard_name' => 'web']);

        foreach ([
            'check_in_time' => '15:00',
            'cancellation_cutoff_hours' => '48',
        ] as $key => $value) {
            Settings::updateOrCreate(['key' => $key, 'domain' => null], ['value' => $value, 'type' => 'string']);
        }
        flush_site_settings();
    }

    private function registration(array $overrides = []): Registration
    {
        $roomType = RoomType::create([
            'name' => 'Stay Room '.uniqid(),
            'slug' => 'stay-room-'.uniqid(),
            'price' => 40000,
            'capacity' => 2,
            'is_active' => true,
        ]);
        $unit = RoomUnit::create([
            'room_type_id' => $roomType->id,
            'room_number' => 'NS-'.rand(100, 999),
            'floor' => 1,
            'status' => 'available',
        ]);
        $guest = Guest::create([
            'full_name' => 'Stay Guest',
            'contact_number' => '080'.rand(10000000, 99999999),
            'email' => 'stay'.uniqid().'@example.com',
            'nationality' => 'Nigerian',
            'gender' => 'female',
        ]);

        return Registration::create(array_merge([
            'guest_id' => $guest->id,
            'full_name' => $guest->full_name,
            'contact_number' => $guest->contact_number,
            'email' => $guest->email,
            'room_type_id' => $roomType->id,
            'room_unit_id' => $unit->id,
            'room_allocation' => $unit->room_number,
            'room_rate' => 40000,
            'check_in' => now('Africa/Lagos')->subDay()->startOfDay(),
            'check_out' => now('Africa/Lagos')->addDays(2)->startOfDay(),
            'stay_status' => 'reserved',
            'no_of_nights' => 3,
            'total_amount' => 120000,
        ], $overrides));
    }

    private function manager(): User
    {
        $user = User::factory()->create(['type' => 'staff', 'status' => 'active']);
        $user->givePermissionTo(['access_frontdesk_dashboard', 'frontdesk.charges.approve']);

        return $user;
    }

    #[Test]
    public function no_show_requires_a_contact_note(): void
    {
        $registration = $this->registration();

        $this->expectException(ValidationException::class);

        app(ReservationCancellationService::class)
            ->markNoShow($registration, '   ', $this->manager());
    }

    #[Test]
    public function no_show_posts_the_first_night_charge_and_records_the_contact_attempt(): void
    {
        $registration = $this->registration();
        $manager = $this->manager();

        $log = app(ReservationCancellationService::class)
            ->markNoShow($registration, 'Called twice on 08 Dec, WhatsApp delivered, no response.', $manager);

        $registration->refresh();

        $this->assertSame('no_show', $registration->stay_status);
        $this->assertNotNull($registration->no_show_contacted_at);
        $this->assertSame($manager->id, $registration->no_show_contacted_by);
        $this->assertSame('no_show', $log->reason_type);
        $this->assertEquals(40000.0, (float) RegistrationCharge::where('registration_id', $registration->id)->where('charge_type', 'no_show')->sum('amount'));
    }

    #[Test]
    public function early_departure_checkout_charges_remaining_nights(): void
    {
        $registration = $this->registration([
            'check_in' => now('Africa/Lagos')->subDays(2)->startOfDay(),
            'check_out' => now('Africa/Lagos')->addDays(2)->startOfDay(),
            'stay_status' => 'checked_in',
            'total_amount' => 160000,
        ]);
        $manager = $this->manager();

        $this->actingAs($manager)
            ->post(route('frontdesk.registrations.checkout', $registration), [
                'early_departure_action' => 'apply',
            ])
            ->assertSessionHas('success');

        $registration->refresh();

        $this->assertSame('checked_out', $registration->stay_status);
        $this->assertSame(80000.0, (float) $registration->early_departure_charge);
        $this->assertEquals(80000.0, (float) RegistrationCharge::where('registration_id', $registration->id)->where('charge_type', 'early_departure')->sum('amount'));
        $this->assertSame(160000.0, (float) $registration->total_amount);
    }

    #[Test]
    public function early_departure_can_be_waived_by_an_authorised_manager(): void
    {
        $registration = $this->registration([
            'check_in' => now('Africa/Lagos')->subDays(2)->startOfDay(),
            'check_out' => now('Africa/Lagos')->addDays(2)->startOfDay(),
            'stay_status' => 'checked_in',
        ]);
        $manager = $this->manager();

        $this->actingAs($manager)
            ->post(route('frontdesk.registrations.checkout', $registration), [
                'early_departure_action' => 'waive',
                'early_departure_note' => 'Guest had a medical emergency; management approved waiver.',
                'approved_by' => $manager->id,
            ])
            ->assertSessionHas('success');

        $registration->refresh();

        $this->assertTrue($registration->early_departure_waived);
        $this->assertSame(0.0, (float) $registration->early_departure_charge);
        $this->assertSame(80000.0, (float) $registration->total_amount);
        $this->assertDatabaseHas('reservation_exceptions', [
            'registration_id' => $registration->id,
            'exception_type' => 'early_departure_charge_waived',
            'approved_by' => $manager->id,
        ]);
    }

    #[Test]
    public function booking_no_show_creates_a_stay_record_and_posts_the_first_night(): void
    {
        $roomType = RoomType::create([
            'name' => 'No-show Booking Room '.uniqid(),
            'slug' => 'no-show-booking-'.uniqid(),
            'price' => 40000,
            'capacity' => 2,
            'is_active' => true,
        ]);

        $booking = Booking::create([
            'booking_reference' => 'BK-NOSHOW-'.uniqid(),
            'room_type_id' => $roomType->id,
            'guest_name' => 'No-show Booking Guest',
            'guest_email' => 'noshow'.uniqid().'@example.com',
            'guest_phone' => '08012345678',
            'check_in_date' => now('Africa/Lagos')->subDay(),
            'check_out_date' => now('Africa/Lagos')->addDay(),
            'adults' => 1,
            'total_amount' => 80000,
            'amount_paid' => 0,
            'payment_status' => 'pending',
            'status' => 'confirmed',
            'payment_method' => 'paystack',
            'payment_plan' => 'deposit',
            'deposit_amount' => 40000,
        ]);

        $this->actingAs($this->manager())
            ->post(route('frontdesk.bookings.no-show', $booking), [
                'contact_note' => 'Called and emailed; no response before midnight.',
            ])
            ->assertRedirect();

        $booking->refresh();
        $this->assertSame('no_show', $booking->status);

        $registration = Registration::where('booking_id', $booking->id)->firstOrFail();
        $this->assertSame('no_show', $registration->stay_status);
        $this->assertEquals(40000.0, (float) RegistrationCharge::where('registration_id', $registration->id)->where('charge_type', 'no_show')->sum('amount'));
    }

    #[Test]
    public function checkout_preview_shows_the_remaining_night_charge(): void
    {
        $registration = $this->registration([
            'check_in' => now('Africa/Lagos')->subDays(2)->startOfDay(),
            'check_out' => now('Africa/Lagos')->addDays(2)->startOfDay(),
            'stay_status' => 'checked_in',
        ]);

        $this->actingAs($this->manager())
            ->get(route('frontdesk.registrations.checkout.preview', $registration))
            ->assertOk()
            ->assertSee('Remaining confirmed nights')
            ->assertSee('80,000.00');
    }
}
