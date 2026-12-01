<?php

namespace Modules\Website\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Modules\Website\Models\NearbyPlace;
use Modules\Website\Models\Settings;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ContentAndImagesTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([ValidateCsrfToken::class]);
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        Permission::firstOrCreate(['name' => 'access_website_dashboard', 'guard_name' => 'web']);
        flush_site_settings();
    }

    private function setting(string $key, string $value): void
    {
        Settings::updateOrCreate(
            ['key' => $key, 'domain' => null],
            ['value' => $value, 'type' => 'string']
        );

        flush_site_settings();
    }

    #[Test]
    public function image_component_renders_a_fallback_for_missing_images(): void
    {
        $html = $this->blade('<x-site-image src="images/does-not-exist.jpg" alt="Missing" class="photo" />');

        $html->assertSee('images/does-not-exist.jpg');
        $html->assertSee('site-share.png');
        $html->assertSee('onerror=', false);
        $html->assertSee('class="photo"', false);
    }

    #[Test]
    public function team_section_is_hidden_without_configured_members(): void
    {
        $this->get(route('website.about'))
            ->assertOk()
            ->assertDontSee('Meet Our Team');
    }

    #[Test]
    public function team_section_renders_only_configured_members(): void
    {
        $this->setting('gm_name', 'Configured Manager');
        $this->setting('gm_title', 'General Manager');

        $response = $this->get(route('website.about'));

        $response->assertOk();
        $response->assertSee('Meet Our Team');
        $response->assertSee('Configured Manager');
        $response->assertDontSee('Jane');
        $response->assertDontSee('Emily');
    }

    #[Test]
    public function testimonials_section_is_hidden_with_zero_reviews(): void
    {
        $this->get(route('website.home'))
            ->assertOk()
            ->assertDontSee('What Our Guests Say')
            ->assertDontSee('TrustScore');
    }

    #[Test]
    public function nearby_places_render_for_a_configured_branch(): void
    {
        $this->setting('branch_primary_name', 'Configured Branch');

        NearbyPlace::create([
            'branch' => 'primary',
            'name' => 'Configured Landmark',
            'distance' => '1.2',
            'unit' => 'km',
            'sort_order' => 1,
        ]);

        $this->get(route('website.location'))
            ->assertOk()
            ->assertSee('Configured Branch')
            ->assertSee('Nearby Attractions')
            ->assertSee('Configured Landmark');
    }

    #[Test]
    public function nearby_places_are_hidden_when_empty(): void
    {
        $this->get(route('website.location'))
            ->assertOk()
            ->assertDontSee('Nearby Attractions')
            ->assertDontSee('Famous Museum');
    }

    #[Test]
    public function admin_can_add_a_nearby_place(): void
    {
        $user = User::factory()->create([
            'type' => 'staff',
            'status' => 'active',
        ]);
        $user->givePermissionTo('access_website_dashboard');

        $this->actingAs($user)
            ->post(route('website.admin.nearby-places.store'), [
                'branch' => 'primary',
                'name' => 'Admin Landmark',
                'distance' => '2',
                'unit' => 'km',
                'sort_order' => 3,
            ])
            ->assertRedirect(route('website.admin.nearby-places.index'));

        $this->assertDatabaseHas('nearby_places', [
            'branch' => 'primary',
            'name' => 'Admin Landmark',
        ]);
    }
}
