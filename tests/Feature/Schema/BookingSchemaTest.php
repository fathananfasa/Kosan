<?php

namespace Tests\Feature\Schema;

use App\Enums\BookingStatus;
use App\Enums\InvoiceStatus;
use App\Models\Booking;
use App\Models\Invoice;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_room_can_only_have_one_live_booking(): void
    {
        $room = Room::factory()->create();
        Booking::factory()->for($room)->create(['status' => BookingStatus::Pending]);

        $this->expectException(QueryException::class);

        Booking::factory()->for($room)->create(['status' => BookingStatus::Active]);
    }

    public function test_room_can_have_new_booking_after_previous_ended(): void
    {
        $room = Room::factory()->create();
        Booking::factory()->for($room)->create(['status' => BookingStatus::Ended]);
        $second = Booking::factory()->for($room)->create(['status' => BookingStatus::Pending]);

        $this->assertSame(BookingStatus::Pending, $second->fresh()->status);
        $this->assertDatabaseCount('bookings', 2);
    }

    public function test_invoice_is_unique_per_booking_period(): void
    {
        $booking = Booking::factory()->create();
        Invoice::factory()->for($booking)->create(['period_start' => '2026-01-01']);

        $this->expectException(QueryException::class);

        Invoice::factory()->for($booking)->create(['period_start' => '2026-01-01']);
    }

    public function test_booking_and_invoice_casts(): void
    {
        $tenant = User::factory()->tenant()->create();
        $booking = Booking::factory()->for($tenant, 'tenant')->create([
            'price_monthly' => 1500000,
            'start_date' => '2026-01-31',
        ]);
        $invoice = Invoice::factory()->for($booking)->create(['status' => InvoiceStatus::Unpaid]);

        $this->assertSame(1500000, $booking->fresh()->price_monthly);
        $this->assertSame(BookingStatus::Pending, $booking->fresh()->status);
        $this->assertSame(InvoiceStatus::Unpaid, $invoice->fresh()->status);
        $this->assertTrue($booking->tenant->is($tenant));
        $this->assertTrue($invoice->booking->is($booking));
    }
}
