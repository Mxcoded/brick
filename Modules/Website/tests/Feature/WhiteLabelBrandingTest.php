<?php

namespace Modules\Website\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Website\Models\Settings;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class WhiteLabelBrandingTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([ValidateCsrfToken::class]);

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        Permission::firstOrCreate(['name' => 'access_website_dashboard', 'guard_name' => 'web']);
    }

    private function setting(string $key, ?string $value, ?string $domain = null): void
    {
        Settings::updateOrCreate(
            ['key' => $key, 'domain' => $domain],
            ['value' => $value, 'type' => 'string']
        );

        flush_site_settings();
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
    public function guest_pages_use_configured_hotel_name_in_title_and_meta(): void
    {
        $this->setting('hotel_name', 'Testing Hotel');
        $this->setting('title_template', '{title} | {hotel_name}');
        $this->setting('description', 'A neutral configured description.');

        $response = $this->get(route('website.home'));

        $response->assertOk();
        $response->assertSee('<title>Home | Testing Hotel</title>', false);
        $response->assertSee('Testing Hotel');
        $response->assertSee('A neutral configured description.');
        $response->assertDontSee('INNCORE');
    }

    #[Test]
    public function domain_specific_setting_overrides_the_global_value(): void
    {
        $this->setting('hotel_name', 'Global Hotel');
        $this->setting('hotel_name', 'Domain Hotel', 'example.test');

        $response = $this->get('http://example.test/website');

        $response->assertOk();
        $response->assertSee('Domain Hotel');
        $response->assertDontSee('Global Hotel');
    }

    #[Test]
    public function powered_by_credit_is_optional(): void
    {
        $this->setting('hotel_name', 'Credit Test Hotel');
        $this->setting('powered_by_enabled', '0');

        $this->get(route('website.home'))->assertDontSee('Powered by INNCORE');

        $this->setting('powered_by_enabled', '1');

        $this->get(route('website.home'))->assertSee('Powered by INNCORE');
    }

    #[Test]
    public function hotel_schema_uses_settings_and_omits_unconfigured_claims(): void
    {
        $this->setting('hotel_name', 'Schema Hotel');
        $this->setting('phone', '+10000000000');
        $this->setting('address', '1 Configured Street');

        $response = $this->get(route('website.home'));

        $response->assertSee('"@type": "Hotel"', false);
        $response->assertSee('"name": "Schema Hotel"', false);
        $response->assertSee('"telephone": "+10000000000"', false);
        $response->assertSee('"streetAddress": "1 Configured Street"', false);
        $response->assertDontSee('24 Jose Marti', false);
    }

    #[Test]
    public function share_image_falls_back_to_the_packaged_placeholder(): void
    {
        $this->setting('hotel_name', 'Image Test Hotel');

        $response = $this->get(route('website.home'));

        $response->assertSee(asset('images/site-share.png'));
        $this->assertFileExists(public_path('images/site-share.png'));
    }

    #[Test]
    public function web_manifest_is_settings_driven(): void
    {
        $this->setting('hotel_name', 'Manifest Hotel');
        $this->setting('short_name', 'Manifest');

        $response = $this->get(route('website.manifest'));

        $response->assertOk();
        $response->assertJson([
            'name' => 'Manifest Hotel',
            'short_name' => 'Manifest',
        ]);
    }

    #[Test]
    public function admin_can_view_branding_settings(): void
    {
        $this->actingAs($this->admin())
            ->get(route('website.admin.settings.branding'))
            ->assertOk()
            ->assertSee('Branding');
    }

    #[Test]
    public function admin_can_save_branding_settings_and_upload_a_share_image(): void
    {
        Storage::fake('public');

        $response = $this->actingAs($this->admin())->put(route('website.admin.settings.branding.update'), [
            'hotel_name' => 'Saved Hotel',
            'description' => 'Saved description',
            'powered_by_enabled' => '1',
            'share_image' => UploadedFile::fake()->image('share.jpg', 1200, 630),
        ]);

        $response->assertRedirect(route('website.admin.settings.branding'));
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('settings', [
            'key' => 'hotel_name',
            'value' => 'Saved Hotel',
            'domain' => null,
        ]);

        $path = Settings::where('key', 'share_image')->whereNull('domain')->value('value');
        $this->assertNotNull($path);
        Storage::disk('public')->assertExists($path);
    }

    #[Test]
    public function branding_form_always_saves_global_settings_and_is_visible_on_the_site(): void
    {
        $response = $this->actingAs($this->admin())->put(route('website.admin.settings.branding.update'), [
            'hotel_name' => 'Visible Global Hotel',
            'description' => 'Visible global description.',
            'domain' => 'legacy.example',
        ]);

        $response->assertRedirect(route('website.admin.settings.branding'));
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('settings', [
            'key' => 'hotel_name',
            'domain' => null,
            'value' => 'Visible Global Hotel',
        ]);

        $this->get(route('website.home'))
            ->assertOk()
            ->assertSee('Visible Global Hotel')
            ->assertSee('Visible global description.');
    }

    #[Test]
    public function legacy_domain_scoped_values_are_promoted_to_global_settings(): void
    {
        Settings::whereNotNull('domain')->delete();

        Settings::create([
            'key' => 'legacy_test_key',
            'domain' => 'legacy.example',
            'value' => 'Legacy value',
            'type' => 'string',
        ]);

        $this->actingAs($this->admin())
            ->get(route('website.admin.settings.branding'))
            ->assertOk();

        $this->assertDatabaseHas('settings', [
            'key' => 'legacy_test_key',
            'domain' => null,
            'value' => 'Legacy value',
        ]);
    }

    #[Test]
    public function share_image_must_be_at_least_1200_by_630(): void
    {
        $response = $this->actingAs($this->admin())->put(route('website.admin.settings.branding.update'), [
            'hotel_name' => 'Too Small Hotel',
            'share_image' => UploadedFile::fake()->image('share.jpg', 600, 300),
        ]);

        $response->assertSessionHasErrors('share_image');
    }
}
