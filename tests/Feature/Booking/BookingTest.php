<?php

namespace Tests\Feature\Booking;

use App\Enums\BookingStatus;
use App\Enums\InvoiceStatus;
use App\Enums\RoomStatus;
use App\Models\Booking;
use App\Models\Invoice;
use App\Models\Property;
use App\Models\Room;
use App\Models\User;
use App\Services\MidtransService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Mockery\MockInterface;
use RuntimeException;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function mockSnapToken(string $token = 'snap-token-test'): void
    {
        $this->mock(MidtransService::class, function (MockInterface $mock) use ($token): void {
            $mock->shouldReceive('createSnapToken')->andReturn($token);
        });
    }

    public function test_tenant_creates_pending_booking_with_unpaid_invoice_and_snap_token(): void
    {
        Carbon::setTestNow('2026-01-15 10:00:00');
        $this->mockSnapToken();

        $tenant = User::factory()->create();
        $room = Room::factory()->create(['price_monthly' => 1_500_000]);

        $response = $this->actingAs($tenant)->post("/rooms/{$room->id}/book", [
            'start_date' => '2026-01-20',
        ]);

        $booking = Booking::sole();

        $response->assertRedirect(route('bookings.show', $booking, absolute: false));

        $this->assertSame(BookingStatus::Pending, $booking->status);
        $this->assertSame($tenant->id, $booking->tenant_id);
        $this->assertSame($room->id, $booking->room_id);
        $this->assertSame(1_500_000, $booking->price_monthly);
        $this->assertSame('2026-01-20', $booking->start_date->toDateString());
        $this->assertNull($booking->next_billing_date);
        $this->assertSame(RoomStatus::Available, $room->fresh()->status);

        $invoice = Invoice::sole();

        $this->assertSame(InvoiceStatus::Unpaid, $invoice->status);
        $this->assertSame($booking->id, $invoice->booking_id);
        $this->assertSame('INV-'.$booking->id.'-20260120', $invoice->order_id);
        $this->assertSame(1_500_000, $invoice->amount);
        $this->assertSame('2026-01-20', $invoice->period_start->toDateString());
        $this->assertSame('2026-02-20', $invoice->period_end->toDateString());
        $this->assertSame('2026-01-20', $invoice->due_date->toDateString());
        $this->assertSame('snap-token-test', $invoice->snap_token);
        $this->assertNull($invoice->paid_at);
    }

    public function test_second_booking_on_same_room_is_rejected(): void
    {
        $this->mock(MidtransService::class, function (MockInterface $mock): void {
            $mock->shouldNotReceive('createSnapToken');
        });

        $room = Room::factory()->create();
        $existingBooking = Booking::factory()->for($room)->create();
        $tenant = User::factory()->create();

        $response = $this->actingAs($tenant)->post("/rooms/{$room->id}/book", [
            'start_date' => now()->addDay()->toDateString(),
        ]);

        $response->assertSessionHasErrors('room');
        $this->assertSame(1, Booking::count());
        $this->assertSame($existingBooking->id, Booking::sole()->id);
        $this->assertSame(0, Invoice::count());
        $this->assertSame(RoomStatus::Available, $room->fresh()->status);
    }

    public function test_database_rejects_two_live_bookings_for_the_same_room(): void
    {
        $room = Room::factory()->create();
        Booking::factory()->for($room)->create();

        $this->expectException(QueryException::class);

        Booking::factory()->for($room)->create();
    }

    public function test_start_date_must_be_today_or_later(): void
    {
        Carbon::setTestNow('2026-01-15 10:00:00');

        $tenant = User::factory()->create();
        $room = Room::factory()->create();

        $response = $this->actingAs($tenant)->post("/rooms/{$room->id}/book", [
            'start_date' => '2026-01-14',
        ]);

        $response->assertSessionHasErrors('start_date');
        $this->assertSame(0, Booking::count());
    }

    public function test_start_date_must_be_within_thirty_days(): void
    {
        Carbon::setTestNow('2026-01-15 10:00:00');

        $tenant = User::factory()->create();
        $room = Room::factory()->create();

        $response = $this->actingAs($tenant)->post("/rooms/{$room->id}/book", [
            'start_date' => '2026-02-15',
        ]);

        $response->assertSessionHasErrors('start_date');
        $this->assertSame(0, Booking::count());
    }

    public function test_month_end_start_date_does_not_overflow(): void
    {
        Carbon::setTestNow('2026-01-15 10:00:00');
        $this->mockSnapToken();

        $tenant = User::factory()->create();
        $room = Room::factory()->create();

        $this->actingAs($tenant)->post("/rooms/{$room->id}/book", [
            'start_date' => '2026-01-31',
        ])->assertSessionHasNoErrors();

        $invoice = Invoice::sole();

        $this->assertSame('2026-01-31', $invoice->period_start->toDateString());
        $this->assertSame('2026-02-28', $invoice->period_end->toDateString());
    }

    public function test_month_end_start_date_does_not_overflow_in_leap_year(): void
    {
        Carbon::setTestNow('2028-01-15 10:00:00');
        $this->mockSnapToken();

        $tenant = User::factory()->create();
        $room = Room::factory()->create();

        $this->actingAs($tenant)->post("/rooms/{$room->id}/book", [
            'start_date' => '2028-01-31',
        ])->assertSessionHasNoErrors();

        $this->assertSame('2028-02-29', Invoice::sole()->period_end->toDateString());
    }

    public function test_racing_booking_is_rejected_by_unique_index_with_friendly_error(): void
    {
        $tenant = User::factory()->create();
        $otherTenant = User::factory()->create();
        $room = Room::factory()->create();

        Booking::creating(function () use ($room, $otherTenant): void {
            DB::table('bookings')->insert([
                'room_id' => $room->id,
                'tenant_id' => $otherTenant->id,
                'status' => BookingStatus::Pending->value,
                'price_monthly' => $room->price_monthly,
                'start_date' => now()->addDay()->toDateString(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        $response = $this->actingAs($tenant)->post("/rooms/{$room->id}/book", [
            'start_date' => now()->addDay()->toDateString(),
        ]);

        $response->assertSessionHasErrors([
            'room' => 'Kamar ini baru saja dibooking orang lain. Silakan pilih kamar lain.',
        ]);
    }

    public function test_payment_setup_failure_rolls_back_booking_and_invoice(): void
    {
        $this->mock(MidtransService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('createSnapToken')->andThrow(new RuntimeException('Snap unavailable'));
        });

        $tenant = User::factory()->create();
        $room = Room::factory()->create();

        $response = $this->actingAs($tenant)->post("/rooms/{$room->id}/book", [
            'start_date' => now()->addDay()->toDateString(),
        ]);

        $response->assertSessionHasErrors([
            'payment' => 'Pembayaran belum bisa disiapkan. Silakan coba lagi.',
        ]);

        $this->assertSame(0, Booking::count());
        $this->assertSame(0, Invoice::count());
        $this->assertSame(RoomStatus::Available, $room->fresh()->status);
    }

    public function test_unpublished_property_cannot_be_booked(): void
    {
        $tenant = User::factory()->create();
        $room = Room::factory()
            ->for(Property::factory()->unpublished())
            ->create();

        $this->actingAs($tenant)->get("/rooms/{$room->id}/book")->assertNotFound();
        $this->actingAs($tenant)->post("/rooms/{$room->id}/book", [
            'start_date' => now()->addDay()->toDateString(),
        ])->assertNotFound();

        $this->assertSame(0, Booking::count());
    }

    public function test_unavailable_room_cannot_be_booked(): void
    {
        $tenant = User::factory()->create();
        $room = Room::factory()->occupied()->create();

        $this->actingAs($tenant)->get("/rooms/{$room->id}/book")->assertNotFound();
        $this->actingAs($tenant)->post("/rooms/{$room->id}/book", [
            'start_date' => now()->addDay()->toDateString(),
        ])->assertNotFound();

        $this->assertSame(0, Booking::count());
    }

    public function test_tenant_with_incomplete_profile_is_redirected_before_booking(): void
    {
        $tenant = User::factory()->withoutPhone()->create();
        $room = Room::factory()->create();

        $this->actingAs($tenant)->get("/rooms/{$room->id}/book")
            ->assertRedirect(route('profile.complete.show', absolute: false));

        $this->actingAs($tenant)->post("/rooms/{$room->id}/book", [
            'start_date' => now()->addDay()->toDateString(),
        ])->assertRedirect(route('profile.complete.show', absolute: false));

        $this->assertSame(0, Booking::count());
    }

    public function test_owner_cannot_access_booking_routes(): void
    {
        $owner = User::factory()->owner()->create();
        $room = Room::factory()->create();

        $this->actingAs($owner)->get("/rooms/{$room->id}/book")->assertForbidden();
        $this->actingAs($owner)->post("/rooms/{$room->id}/book", [
            'start_date' => now()->addDay()->toDateString(),
        ])->assertForbidden();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $room = Room::factory()->create();

        $this->get("/rooms/{$room->id}/book")->assertRedirect('/login');
    }
}
