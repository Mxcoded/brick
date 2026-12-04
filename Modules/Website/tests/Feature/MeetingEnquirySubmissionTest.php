<?php

namespace Modules\Website\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Queue;
use Modules\Banquet\Jobs\SendBanquetEnquiryEmail;
use Modules\Banquet\Models\BanquetEnquiry;
use Modules\Website\Models\Settings;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class MeetingEnquirySubmissionTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([ValidateCsrfToken::class]);
        Queue::fake();

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        Permission::firstOrCreate(['name' => 'access_banquet_dashboard', 'guard_name' => 'web']);
    }

    private function validPayload(): array
    {
        return [
            '_form_token' => encrypt(now()->subSeconds(5)->timestamp),
            'website_url' => '',
            'phone_number' => '',
            'name' => 'Enquiry Test Guest',
            'email' => 'enquiry-test@example.com',
            'phone' => '08012345678',
            'preferred_contact_method' => 'Email',
            'company' => 'Test Company',
            'event_type' => 'Conference',
            'event_date' => now()->addDays(10)->format('Y-m-d'),
            'event_end_date' => now()->addDays(12)->format('Y-m-d'),
            'guest_count' => 25,
            'start_time' => '09:00',
            'end_time' => '17:00',
            'setup_style' => 'Theatre',
            'catering_option' => 'Full Catering',
            'accommodation_required' => '1',
            'rooms_required' => 2,
            'arrival_date' => now()->addDays(9)->format('Y-m-d'),
            'departure_date' => now()->addDays(11)->format('Y-m-d'),
            'parking_required' => '1',
            'site_inspection_required' => '1',
            'hear_about_us' => 'Website',
            'special_requirements' => 'Projector and microphones.',
            'venue_interest' => 'Main Hall',
            'preferred_branch' => 'primary',
            'catering_details' => 'Morning tea and lunch.',
            'audio_visual_requirements' => 'Projector and microphones.',
            'parking_vehicles' => 20,
            'site_inspection_notes' => 'Week of 7 December.',
            'privacy_consent' => '1',
        ];
    }

    #[Test]
    public function form_shows_privacy_consent_and_optional_turnstile(): void
    {
        $this->get(route('website.meeting-enquiry'))
            ->assertOk()
            ->assertSee('name="privacy_consent"', false)
            ->assertSee(route('policies.privacy'), false);

        Settings::updateOrCreate(
            ['key' => 'turnstile_enabled', 'domain' => null],
            ['value' => '1', 'type' => 'string']
        );
        Settings::updateOrCreate(
            ['key' => 'turnstile_site_key', 'domain' => null],
            ['value' => 'test-site-key', 'type' => 'string']
        );
        flush_site_settings();

        $this->get(route('website.meeting-enquiry'))
            ->assertOk()
            ->assertSee('cf-turnstile', false)
            ->assertSee('test-site-key', false);
    }

    #[Test]
    public function preferred_contact_method_is_required(): void
    {
        $payload = $this->validPayload();
        unset($payload['preferred_contact_method']);

        $this->post(route('website.meeting-enquiry.store'), $payload)
            ->assertSessionHasErrors('preferred_contact_method');
    }

    #[Test]
    public function event_end_date_before_start_date_is_rejected(): void
    {
        $payload = $this->validPayload();
        $payload['event_end_date'] = now()->addDays(9)->format('Y-m-d');

        $this->post(route('website.meeting-enquiry.store'), $payload)
            ->assertSessionHasErrors('event_end_date');
    }

    #[Test]
    public function event_duration_longer_than_the_configured_maximum_is_rejected(): void
    {
        Settings::updateOrCreate(
            ['key' => 'events_enquiry_max_duration_days', 'domain' => null],
            ['value' => '2', 'type' => 'string']
        );
        flush_site_settings();

        $payload = $this->validPayload();
        $payload['event_end_date'] = now()->addDays(14)->format('Y-m-d');

        $this->post(route('website.meeting-enquiry.store'), $payload)
            ->assertSessionHasErrors('event_end_date');
    }

    #[Test]
    public function single_day_event_accepts_matching_start_and_end_dates(): void
    {
        $payload = $this->validPayload();
        $payload['event_end_date'] = $payload['event_date'];

        $this->post(route('website.meeting-enquiry.store'), $payload)
            ->assertSessionHasNoErrors();

        $enquiry = BanquetEnquiry::where('email', 'enquiry-test@example.com')->firstOrFail();

        $this->assertTrue($enquiry->event_end_date->isSameDay($enquiry->event_date));
    }

    #[Test]
    public function event_at_the_configured_maximum_duration_is_accepted(): void
    {
        Settings::updateOrCreate(
            ['key' => 'events_enquiry_max_duration_days', 'domain' => null],
            ['value' => '3', 'type' => 'string']
        );
        flush_site_settings();

        $payload = $this->validPayload();
        $payload['event_end_date'] = now()->addDays(12)->format('Y-m-d');

        $this->post(route('website.meeting-enquiry.store'), $payload)
            ->assertSessionHasNoErrors();
    }

    #[Test]
    public function valid_public_submission_is_saved_and_visible_to_banquet_admin(): void
    {
        $response = $this->post(route('website.meeting-enquiry.store'), $this->validPayload());

        $response->assertSessionHasNoErrors();
        $response->assertSessionHas('success');

        $enquiry = BanquetEnquiry::where('email', 'enquiry-test@example.com')->first();

        $this->assertNotNull($enquiry, 'The public enquiry was not saved.');
        $this->assertNotNull($enquiry->reference);
        $this->assertNotNull($enquiry->submitted_at);
        $this->assertNotNull($enquiry->consent_at);
        $this->assertNotNull($enquiry->contact_consent_at);
        $this->assertSame('new', $enquiry->status);
        $this->assertSame('Email', $enquiry->preferred_contact_method);
        $this->assertTrue($enquiry->event_end_date->isSameDay(now()->addDays(12)));
        $this->assertSame('queued', $enquiry->email_status);

        Queue::assertPushed(SendBanquetEnquiryEmail::class, fn ($job) => $job->enquiry->is($enquiry));

        $location = (string) $response->headers->get('Location');
        $this->assertStringStartsWith(url('/meeting-enquiry/thank-you/'), $location);
        $this->assertStringContainsString($enquiry->reference, $location);

        $admin = User::factory()->create([
            'type' => 'staff',
            'status' => 'active',
        ]);
        $admin->givePermissionTo('access_banquet_dashboard');

        $this->actingAs($admin)
            ->get(route('banquet.enquiries.datatable', ['draw' => 1, 'start' => 0, 'length' => 10]))
            ->assertOk()
            ->assertSee('enquiry-test@example.com');
    }
}
