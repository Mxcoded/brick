<?php

namespace Modules\Website\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Modules\Website\Database\Seeders\PolicySeeder;
use Modules\Website\Models\Booking;
use Modules\Website\Models\Policy;
use Modules\Website\Models\RoomType;
use Modules\Website\Models\RoomUnit;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class PolicyAndConsentTest extends TestCase
{
    use DatabaseTransactions;

    private RoomType $roomType;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([ValidateCsrfToken::class]);

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        Permission::firstOrCreate(['name' => 'access_website_dashboard', 'guard_name' => 'web']);

        $this->roomType = RoomType::create([
            'name' => 'Policy Test Room',
            'slug' => 'policy-test-room-'.uniqid(),
            'price' => 25000,
            'capacity' => 2,
            'is_active' => true,
        ]);

        RoomUnit::create([
            'room_type_id' => $this->roomType->id,
            'room_number' => 'P101',
            'floor' => 1,
            'status' => 'available',
        ]);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'room_type_id' => $this->roomType->id,
            'check_in_date' => now()->addDays(1)->format('Y-m-d'),
            'check_out_date' => now()->addDays(3)->format('Y-m-d'),
            'guest_name' => 'Policy Guest',
            'guest_email' => 'policy-'.uniqid().'@example.com',
            'guest_phone' => '08012345678',
            'guest_gender' => 'male',
            'guest_address' => '123 Test Street',
            'guest_nationality' => 'Nigerian',
            'guest_id_type' => 'NIN',
            'guest_id_number' => '12345678901',
            'guest_dob' => '1990-05-15',
            'adults' => 2,
            'children' => 0,
            'payment_method' => 'paystack',
            'payment_plan' => 'deposit',
            'identity_consent' => '1',
            'policy_acknowledgement' => '1',
        ], $overrides);
    }

    private function admin(): User
    {
        $user = User::factory()->create([
            'type' => 'staff',
            'status' => 'active',
        ]);

        $user->givePermissionTo('access_website_dashboard');

        return $user;
    }

    #[Test]
    public function draft_policy_routes_render_policy_content(): void
    {
        $this->seed(PolicySeeder::class);

        foreach (['policies.privacy', 'policies.terms', 'policies.cancellation'] as $route) {
            $this->get(route($route))
                ->assertOk()
                ->assertSee('DRAFT')
                ->assertSee('FOR LEGAL REVIEW');
        }

        $this->get(route('policies.privacy'))->assertSee('Privacy Policy');
        $this->get(route('policies.terms'))->assertSee('Terms of Service');
        $this->get(route('policies.cancellation'))->assertSee('Cancellation and Refund Policy');
    }

    #[Test]
    public function footer_and_registration_links_point_to_policy_routes(): void
    {
        $this->seed(PolicySeeder::class);

        $this->get(route('website.home'))
            ->assertOk()
            ->assertSee(route('policies.privacy'), false)
            ->assertSee(route('policies.terms'), false);

        $this->get(route('register'))
            ->assertOk()
            ->assertSee(route('policies.terms'), false)
            ->assertSee(route('policies.privacy'), false);
    }

    #[Test]
    public function booking_form_shows_identity_notice_and_cancellation_acknowledgement(): void
    {
        $this->get(route('website.booking', ['room_type_id' => $this->roomType->id]))
            ->assertOk()
            ->assertSee('Identity document notice')
            ->assertSee('identity_consent', false)
            ->assertSee(route('policies.cancellation'), false)
            ->assertSee('policy_acknowledgement', false);
    }

    #[Test]
    public function booking_requires_identity_and_policy_consents(): void
    {
        $payload = $this->payload();
        unset($payload['identity_consent'], $payload['policy_acknowledgement']);

        $this->post(route('website.booking.store'), $payload)
            ->assertSessionHasErrors(['identity_consent', 'policy_acknowledgement']);
    }

    #[Test]
    public function accepted_consents_are_timestamped_on_the_booking(): void
    {
        $payload = $this->payload();

        $this->post(route('website.booking.store'), $payload)
            ->assertSessionHasNoErrors();

        $booking = Booking::where('guest_email', $payload['guest_email'])->firstOrFail();

        $this->assertNotNull($booking->identity_consent_at);
        $this->assertNotNull($booking->policy_acknowledged_at);
        $this->assertSame('direct', $booking->source_channel);
        $this->assertSame(2, $booking->guest_count);
        $this->assertGreaterThan(0, (float) $booking->agreed_total);
    }

    #[Test]
    public function admin_can_edit_policy_content(): void
    {
        $policy = Policy::create([
            'slug' => 'privacy-policy',
            'title' => 'Privacy Policy',
            'body' => 'Original body',
            'status' => 'draft',
            'is_draft' => true,
        ]);

        $this->actingAs($this->admin())
            ->put(route('website.admin.policies.update', $policy), [
                'title' => 'Updated Privacy Policy',
                'body' => 'Updated policy body',
                'status' => 'published',
                'is_draft' => '0',
            ])
            ->assertRedirect(route('website.admin.policies.edit', $policy));

        $policy->refresh();

        $this->assertSame('Updated Privacy Policy', $policy->title);
        $this->assertSame('Updated policy body', $policy->body);
        $this->assertFalse($policy->is_draft);
    }
}
