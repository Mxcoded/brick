<?php

namespace Modules\Website\Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Modules\Website\Database\Seeders\DiningSeeder;
use Modules\Website\Models\Dining;
use Modules\Website\Models\Settings;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class MarketingClaimsTest extends TestCase
{
    use DatabaseTransactions;

    private function setting(string $key, string $value): void
    {
        Settings::updateOrCreate(
            ['key' => $key, 'domain' => null],
            ['value' => $value, 'type' => 'string']
        );

        flush_site_settings();
    }

    #[Test]
    public function guest_pages_do_not_render_unverified_award_or_chef_claims(): void
    {
        $this->seed(DiningSeeder::class);

        $dining = Dining::firstOrFail();
        $this->assertStringNotContainsString('Michelin', $dining->description);
        $this->assertStringNotContainsString('award-winning', strtolower($dining->description));

        foreach ([route('website.home'), route('website.about')] as $url) {
            $response = $this->get($url);
            $response->assertOk();
            $response->assertDontSee('Michelin', false);
            $response->assertDontSee('Award-winning', false);
            $response->assertDontSee('award-winning', false);
            $response->assertDontSee('world-class', false);
        }
    }

    #[Test]
    public function restaurant_and_spa_copy_come_from_settings(): void
    {
        $this->setting('restaurant_name', 'Configured Restaurant');
        $this->setting('dining_short_description', 'Configured dining description.');
        $this->setting('spa_name', 'Configured Spa');
        $this->setting('spa_section_intro', 'Configured spa description.');

        $response = $this->get(route('website.home'));

        $response->assertOk();
        $response->assertSee('Configured Restaurant');
        $response->assertSee('Configured dining description.');
        $response->assertSee('Configured Spa');
        $response->assertSee('Configured spa description.');
    }

    #[Test]
    public function about_copy_is_settings_driven(): void
    {
        $this->setting('about_story_1', 'Configured first paragraph.');
        $this->setting('about_story_2', 'Configured second paragraph.');

        $this->get(route('website.about'))
            ->assertOk()
            ->assertSee('Configured first paragraph.')
            ->assertSee('Configured second paragraph.');
    }
}
