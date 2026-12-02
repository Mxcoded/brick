<?php

namespace Modules\Website\Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class MobileChatWidgetTest extends TestCase
{
    use DatabaseTransactions;

    #[Test]
    public function chat_widget_is_not_emitted_without_a_configured_property(): void
    {
        config(['services.tawk.property_id' => null]);

        $this->get(route('website.home'))
            ->assertOk()
            ->assertDontSee('embed.tawk.to', false);
    }

    #[Test]
    public function chat_widget_is_offset_above_the_sticky_mobile_bar(): void
    {
        config([
            'services.tawk.property_id' => 'configured-property',
            'services.tawk.widget_id' => 'configured-widget',
        ]);

        $response = $this->get(route('website.home'));

        $response->assertOk();
        $response->assertSee('embed.tawk.to/configured-property/configured-widget', false);
        $response->assertSee('yOffset: 80', false);
        $response->assertSee('2147483000', false);
        $response->assertSee('env(safe-area-inset-bottom)', false);
    }
}
