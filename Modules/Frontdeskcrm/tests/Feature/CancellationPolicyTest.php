<?php

namespace Modules\Frontdeskcrm\Tests\Feature;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Validation\ValidationException;
use Modules\Frontdeskcrm\Models\Guest;
use Modules\Frontdeskcrm\Models\Registration;
use Modules\Frontdeskcrm\Models\RegistrationCharge;
use Modules\Frontdeskcrm\Services\CancellationPolicyService;
use Modules\Frontdeskcrm\Services\ReservationCancellationService;
use Modules\Website\Models\RoomType;
use Modules\Website\Models\Settings;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class CancellationPolicyTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        Permission::firstOrCreate(['name' => 'frontdesk.charges.approve', 'guard_name' => 'web']);

        foreach ([
            'check_in_time' => '15:00',
            'cancellation_cutoff_mode' => 'hours_before_check_in',
            'cancellation_cutoff_hours' => '48',
        ] as $key => $value) {
            Settings::updateOrCreate(
                ['key' => $key, 'domain' => null],
                ['value' => $value, 'type' => 'string']
            );
        }
        flush_site_settings();
    }

    private function registration(array $overrides = []): Registration
    {
        $roomType = RoomType::create([
            'name' => 'Policy Room '.uniqid(),
            'slug' => 'policy-room-'.uniqid(),
            'price' => 50000,
            'capacity' => 2,
            'is_active' => true,
        ]);

        $guest = Guest::create([
            'full_name' => 'Policy Guest',
            'contact_number' => '080'.rand(10000000, 99999999),
            'email' => 'policy'.uniqid().'@example.com',
            'nationality' => 'Nigerian',
            'gender' => 'male',
        ]);

        return Registration::create(array_merge([
            'guest_id' => $guest->id,
            'full_name' => $guest->full_name,
            'contact_number' => $guest->contact_number,
            'email' => $guest->email,
            'room_type_id' => $roomType->id,
            'room_rate' => 50000,
            'check_in' => now('Africa/Lagos')->addDays(3)->startOfDay(),
            'check_out' => now('Africa/Lagos')->addDays(5)->startOfDay(),
            'stay_status' => 'reserved',
            'no_of_nights' => 2,
            'total_amount' => 100000,
            'cancellation_type' => 'standard',
            'cancellation_charge_rule' => 'standard',
        ], $overrides));
    }

    #[Test]
    public function cancellation_outside_the_window_is_free(): void
    {
        $policy = app(CancellationPolicyService::class)->evaluate($this->registration());

        $this->assertTrue($policy['is_free']);
        $this->assertSame('none', $policy['charge_type']);
        $this->assertSame(0.0, $policy['charge_amount']);
    }

    #[Test]
    public function late_cancellation_charges_the_first_night(): void
    {
        $registration = $this->registration([
            'check_in' => now('Africa/Lagos')->addDay()->startOfDay(),
        ]);

        $policy = app(CancellationPolicyService::class)->evaluate($registration);

        $this->assertFalse($policy['is_free']);
        $this->assertSame('first_night', $policy['charge_type']);
        $this->assertSame(50000.0, $policy['charge_amount']);
    }

    #[Test]
    public function non_refundable_cancellation_charges_the_prepaid_amount(): void
    {
        $registration = $this->registration([
            'check_in' => now('Africa/Lagos')->addDays(10)->startOfDay(),
            'cancellation_type' => 'non_refundable',
            'cancellation_charge_rule' => 'prepaid',
        ]);
        $registration->payments()->create([
            'amount' => 30000,
            'payment_method' => 'cash',
            'payment_date' => now()->toDateString(),
            'received_by' => null,
        ]);

        $policy = app(CancellationPolicyService::class)->evaluate($registration->fresh());

        $this->assertSame('prepaid', $policy['charge_type']);
        $this->assertSame(30000.0, $policy['charge_amount']);
    }

    #[Test]
    public function midnight_cutoff_mode_uses_the_start_of_the_check_in_date(): void
    {
        Settings::updateOrCreate(
            ['key' => 'cancellation_cutoff_mode', 'domain' => null],
            ['value' => 'midnight_before_check_in', 'type' => 'string']
        );
        flush_site_settings();

        $registration = $this->registration([
            'check_in' => now('Africa/Lagos')->addDay()->startOfDay(),
        ]);

        $policy = app(CancellationPolicyService::class)->evaluate($registration);

        $this->assertSame(
            $registration->check_in->copy()->startOfDay()->format('Y-m-d H:i'),
            $policy['cutoff_at']->format('Y-m-d H:i')
        );
    }

    #[Test]
    public function cancellation_is_logged_and_the_charge_is_posted(): void
    {
        $registration = $this->registration([
            'check_in' => now('Africa/Lagos')->addDay()->startOfDay(),
        ]);

        $log = app(ReservationCancellationService::class)->cancel($registration, [
            'channel' => 'phone',
            'reason' => 'Guest changed plans.',
        ]);

        $registration->refresh();

        $this->assertSame('cancelled', $registration->stay_status);
        $this->assertSame('phone', $log->channel);
        $this->assertSame(50000.0, (float) $log->charge_amount);
        $this->assertEquals(50000.0, (float) RegistrationCharge::where('registration_id', $registration->id)->where('charge_type', 'cancellation')->sum('amount'));

        $log->charge_amount = 1;
        $this->assertFalse($log->save());
        $this->assertSame(50000.0, (float) $log->fresh()->charge_amount);
    }

    #[Test]
    public function a_waived_charge_requires_an_authorised_approver_and_keeps_an_exception(): void
    {
        $registration = $this->registration([
            'check_in' => now('Africa/Lagos')->addDay()->startOfDay(),
        ]);
        $manager = User::factory()->create(['type' => 'staff', 'status' => 'active']);
        $manager->givePermissionTo('frontdesk.charges.approve');

        $log = app(ReservationCancellationService::class)->cancel($registration, [
            'channel' => 'phone',
            'reason' => 'Management goodwill.',
            'waive' => 1,
            'exception_reason' => 'Approved by management after service failure.',
            'approved_by' => $manager->id,
        ]);

        $this->assertTrue($log->is_exception);
        $this->assertSame(0.0, (float) $log->charge_amount);
        $this->assertSame($manager->id, $log->approved_by);
        $this->assertDatabaseHas('reservation_exceptions', [
            'registration_id' => $registration->id,
            'exception_type' => 'cancellation_charge_waived',
            'approved_by' => $manager->id,
        ]);
    }

    #[Test]
    public function waiver_without_approver_is_rejected(): void
    {
        $registration = $this->registration([
            'check_in' => now('Africa/Lagos')->addDay()->startOfDay(),
        ]);

        $this->expectException(ValidationException::class);

        app(ReservationCancellationService::class)->cancel($registration, [
            'channel' => 'phone',
            'reason' => 'No approver.',
            'waive' => 1,
            'exception_reason' => 'Trying to waive without approval.',
        ]);
    }

    #[Test]
    public function early_departure_remaining_nights_are_calculated(): void
    {
        $registration = $this->registration([
            'check_in' => now('Africa/Lagos')->subDays(2)->startOfDay(),
            'check_out' => now('Africa/Lagos')->addDays(2)->startOfDay(),
            'stay_status' => 'checked_in',
        ]);

        $amount = app(CancellationPolicyService::class)->remainingNightsAmount($registration, Carbon::now('Africa/Lagos'));

        $this->assertSame(100000.0, $amount);
    }
}
