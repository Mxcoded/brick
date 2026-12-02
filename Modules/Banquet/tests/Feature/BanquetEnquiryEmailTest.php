<?php

namespace Modules\Banquet\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Modules\Banquet\Jobs\SendBanquetEnquiryEmail;
use Modules\Banquet\Mail\BanquetEnquiryConfirmation;
use Modules\Banquet\Mail\BanquetEnquiryMail;
use Modules\Banquet\Models\BanquetEnquiry;
use Modules\Banquet\Services\BanquetEnquiryPdfService;
use Modules\Website\Models\Settings;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class BanquetEnquiryEmailTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([ValidateCsrfToken::class]);
        Storage::fake('local');
        Mail::fake();
        Queue::fake();

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        Permission::firstOrCreate(['name' => 'access_banquet_dashboard', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'banquet.update', 'guard_name' => 'web']);

        foreach ([
            'enquiry_recipient_email' => 'events@example.com',
            'enquiry_cc_emails' => 'cc@example.com',
            'enquiry_bcc_emails' => 'bcc@example.com',
            'email' => 'hotel@example.com',
        ] as $key => $value) {
            Settings::updateOrCreate(
                ['key' => $key, 'domain' => null],
                ['value' => $value, 'type' => 'string']
            );
        }
        flush_site_settings();
    }

    private function enquiry(string $reference = 'EVT-20261202-0001'): BanquetEnquiry
    {
        return BanquetEnquiry::create([
            'name' => 'Email Test Guest',
            'email' => 'guest@example.com',
            'phone' => '08012345678',
            'company' => 'Test Company',
            'event_type' => 'Conference',
            'event_date' => now()->addDays(10)->toDateString(),
            'guest_count' => 30,
            'start_time' => '09:00',
            'end_time' => '17:00',
            'setup_style' => 'Theatre',
            'catering_option' => 'Full Catering',
            'status' => 'Pending',
            'reference' => $reference,
            'submitted_at' => now('Africa/Lagos'),
            'consent_at' => now('Africa/Lagos'),
            'email_status' => 'queued',
        ]);
    }

    private function admin(): User
    {
        $user = User::factory()->create([
            'type' => 'staff',
            'status' => 'active',
        ]);
        $user->givePermissionTo(['access_banquet_dashboard', 'banquet.update']);

        return $user;
    }

    #[Test]
    public function job_generates_pdf_and_sends_internal_and_confirmation_mail(): void
    {
        $enquiry = $this->enquiry();
        $job = new SendBanquetEnquiryEmail($enquiry);

        $job->handle(app(BanquetEnquiryPdfService::class));

        Storage::disk('local')->assertExists('banquet-enquiries/EVT-20261202-0001.pdf');

        Mail::assertSent(BanquetEnquiryMail::class, function (BanquetEnquiryMail $mail) {
            return $mail->hasTo('events@example.com')
                && $mail->hasCc('cc@example.com')
                && $mail->hasBcc('bcc@example.com')
                && $mail->hasReplyTo('guest@example.com')
                && count($mail->attachments()) === 1;
        });

        Mail::assertSent(BanquetEnquiryConfirmation::class, fn ($mail) => $mail->hasTo('guest@example.com'));

        $enquiry->refresh();
        $this->assertSame('sent', $enquiry->email_status);
        $this->assertFalse($enquiry->email_failed);
        $this->assertNotNull($enquiry->email_sent_at);
        $this->assertNotNull($enquiry->pdf_path);
    }

    #[Test]
    public function final_failure_marks_the_enquiry_email_failed(): void
    {
        $enquiry = $this->enquiry('EVT-20261202-0002');

        (new SendBanquetEnquiryEmail($enquiry))->failed(new \RuntimeException('SMTP unavailable'));

        $enquiry->refresh();
        $this->assertSame('failed', $enquiry->email_status);
        $this->assertTrue($enquiry->email_failed);
        $this->assertSame('SMTP unavailable', $enquiry->email_error);
    }

    #[Test]
    public function admin_can_download_pdf_and_resend_the_email(): void
    {
        $enquiry = $this->enquiry('EVT-20261202-0003');
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('banquet.enquiries.pdf', $enquiry->id))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($admin)
            ->post(route('banquet.enquiries.resend-email', $enquiry->id))
            ->assertRedirect();

        Queue::assertPushed(SendBanquetEnquiryEmail::class);
        $this->assertSame('queued', $enquiry->fresh()->email_status);
    }

    #[Test]
    public function test_enquiry_command_creates_pdf_and_queues_delivery(): void
    {
        $this->artisan('events:test-enquiry')
            ->assertSuccessful();

        $enquiry = BanquetEnquiry::query()->where('email', 'test-enquiry@example.test')->firstOrFail();

        Queue::assertPushed(SendBanquetEnquiryEmail::class);
        Storage::disk('local')->assertExists('banquet-enquiries/'.$enquiry->reference.'.pdf');
        $this->assertSame('queued', $enquiry->email_status);
    }

    #[Test]
    public function admin_detail_warns_when_email_delivery_failed(): void
    {
        $enquiry = $this->enquiry('EVT-20261202-0004');
        $enquiry->update([
            'email_status' => 'failed',
            'email_failed' => true,
            'email_error' => 'SMTP unavailable',
        ]);

        $this->actingAs($this->admin())
            ->get(route('banquet.enquiries.show', $enquiry->id))
            ->assertOk()
            ->assertSee('Enquiry email delivery failed')
            ->assertSee('SMTP unavailable')
            ->assertSee(route('banquet.enquiries.pdf', $enquiry->id), false);
    }
}
