<?php

namespace Modules\Website\Tests\Feature;

use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SecurityAndErrorPagesTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([ValidateCsrfToken::class]);
        app('view')->addNamespace('errors', resource_path('views/errors'));
    }

    #[Test]
    public function contact_and_contact_us_both_load_the_form(): void
    {
        $this->get('/contact')->assertOk()->assertSee('Get in Touch');
        $this->get('/contact-us')->assertOk()->assertSee('Get in Touch');
    }

    #[Test]
    public function contact_submission_validates_required_fields(): void
    {
        $this->post('/contact', [])
            ->assertSessionHasErrors(['name', 'email', 'message']);
    }

    #[Test]
    public function error_pages_are_branded_and_do_not_leak_technical_details(): void
    {
        foreach (['errors.404', 'errors.405', 'errors.419', 'errors.500'] as $view) {
            $html = view($view)->render();

            $this->assertStringContainsString('Back to Home', $html);
            $this->assertStringNotContainsString('SQLSTATE', $html);
            $this->assertStringNotContainsString('Stack trace', $html);
            $this->assertStringNotContainsString('vendor/', $html);
        }
    }

    #[Test]
    public function responses_do_not_expose_php_or_framework_versions(): void
    {
        $response = $this->get(route('website.home'));

        $response->assertOk();
        $this->assertFalse($response->headers->has('X-Powered-By'));
        $this->assertStringNotContainsString('Laravel', (string) $response->headers->get('Server'));
    }
}
