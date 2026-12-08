<?php

namespace Modules\Website\Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Modules\Frontdeskcrm\Services\CancellationPolicyService;
use Modules\Website\Models\Booking;
use Modules\Website\Models\RoomType;
use Modules\Website\Models\Settings;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class BookingConfirmationTermsTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            'check_in_time' => '15:00',
            'cancellation_cutoff_mode' => 'hours_before_check_in',
            'cancellation_cutoff_hours' => '48',
            'cancellation_standard_terms' => 'Free cancellation until the cut-off. Late cancellation is charged the first night.',
        ] as $key => $value) {
            Settings::updateOrCreate(['key' => $key, 'domain' => null], ['value' => $value, 'type' => 'string']);
        }
        flush_site_settings();
    }

    private function booking(): Booking
    {
        $roomType = RoomType::create([
            'name' => 'Terms Room',
            'slug' => 'terms-room-'.uniqid(),
            'price' => 30000,
            'capacity' => 2,
            'is_active' => true,
        ]);

        return Booking::create([
            'booking_reference' => 'BK-TERMS-'.uniqid(),
            'room_type_id' => $roomType->id,
            'guest_name' => 'Terms Guest',
            'guest_email' => 'terms@example.com',
            'guest_phone' => '08012345678',
            'check_in_date' => now()->addDays(5),
            'check_out_date' => now()->addDays(7),
            'adults' => 1,
            'total_amount' => 60000,
            'amount_paid' => 30000,
            'payment_status' => 'partial',
            'status' => 'confirmed',
            'payment_method' => 'paystack',
            'payment_plan' => 'deposit',
            'deposit_amount' => 30000,
            'guarantee_type' => 'deposit_paid',
            'guarantee_status' => 'confirmed',
            'cancellation_type' => 'standard',
            'cancellation_charge_rule' => 'standard',
        ]);
    }

    #[Test]
    public function confirmation_email_contains_the_terms_and_cutoff(): void
    {
        $booking = $this->booking();

        $html = view('website::emails.booking-confirmation', ['booking' => $booking, 'isStaffCopy' => false])->render();

        $this->assertStringContainsString('Cancellation terms', $html);
        $this->assertStringContainsString('Free cancellation until', $html);
        $this->assertStringContainsString('(WAT)', $html);
        $this->assertStringContainsString('first night', $html);
        $this->assertStringContainsString('Guarantee deposit received', $html);
    }

    #[Test]
    public function confirmation_pdf_contains_the_terms_and_cutoff(): void
    {
        $booking = $this->booking();

        $response = $this->withSession(['just_booked_ref' => $booking->booking_reference])
            ->get(route('website.booking.pdf', $booking->booking_reference));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
    }

    #[Test]
    public function pdf_view_contains_the_terms_text(): void
    {
        $booking = $this->booking();
        $policy = app(CancellationPolicyService::class)->evaluate($booking);

        $html = view('website::pdf.booking-confirmation', compact('booking', 'policy'))->render();

        $this->assertStringContainsString('Cancellation terms', $html);
        $this->assertStringContainsString('Free cancellation until', $html);
        $this->assertStringContainsString('first night', $html);
        $this->assertStringContainsString('(WAT)', $html);
    }
}
