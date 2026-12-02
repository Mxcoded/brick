<?php

namespace Modules\Website\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Modules\Banquet\Models\BanquetEnquiry;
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
            'company' => 'Test Company',
            'event_type' => 'Conference',
            'event_date' => now()->addDays(10)->format('Y-m-d'),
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
        ];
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
