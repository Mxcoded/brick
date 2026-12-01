<?php

namespace Modules\Website\Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Modules\Website\Models\Booking;
use Modules\Website\Models\RoomType;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ReservationFieldsTest extends TestCase
{
    use DatabaseTransactions;

    #[Test]
    public function new_bookings_have_safe_reservation_defaults(): void
    {
        $roomType = RoomType::create([
            'name' => 'Reservation Field Room',
            'slug' => 'reservation-field-room-'.uniqid(),
            'price' => 20000,
            'capacity' => 2,
            'is_active' => true,
        ]);

        $booking = Booking::create([
            'booking_reference' => 'BK'.uniqid(),
            'room_type_id' => $roomType->id,
            'guest_name' => 'Default Guest',
            'guest_email' => 'default@example.com',
            'guest_phone' => '08012345678',
            'check_in_date' => now()->addDay(),
            'check_out_date' => now()->addDays(2),
            'adults' => 2,
            'total_amount' => 20000,
            'payment_status' => 'pending',
            'status' => 'pending',
            'payment_method' => 'pay_on_arrival',
        ]);

        $booking->refresh();

        $this->assertSame('direct', $booking->source_channel);
        $this->assertSame('0.00', $booking->agreed_total);
        $this->assertSame('0.00', $booking->discount_amount);
        $this->assertSame(1, $booking->guest_count);
        $this->assertNull($booking->meal_plan);
    }
}
