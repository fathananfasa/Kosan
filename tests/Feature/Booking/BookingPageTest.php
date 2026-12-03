<?php

namespace Tests\Feature\Booking;

use App\Models\Booking;
use App\Models\Invoice;
use App\Models\Property;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_booking_form_shows_room_details_for_tenant(): void
    {
        $tenant = User::factory()->create();
        $room = Room::factory()->create(['name' => 'C 3', 'price_monthly' => 1_500_000]);

        $response = $this->actingAs($tenant)->get("/rooms/{$room->id}/book");

        $response
            ->assertOk()
            ->assertSee('Kamar C 3')
            ->assertSee('Rp 1.500.000')
            ->assertSee('Tanggal mulai sewa')
            ->assertSee('Lanjut ke pembayaran');
    }

    public function test_owning_tenant_can_see_snap_payment_page(): void
    {
        config([
            'services.midtrans.client_key' => 'test-client-key',
            'services.midtrans.snap_url' => 'https://app.sandbox.midtrans.com/snap/snap.js',
        ]);

        $tenant = User::factory()->create();
        $room = Room::factory()->create();
        $booking = Booking::factory()->for($room)->for($tenant, 'tenant')->create();
        $invoice = Invoice::factory()->for($booking)->create([
            'order_id' => 'INV-TEST-1',
            'snap_token' => 'snap-token-123',
        ]);

        $response = $this->actingAs($tenant)
            ->get("/bookings/{$booking->id}");

        $response
            ->assertOk()
            ->assertSee('INV-TEST-1')
            ->assertSee('Bayar sekarang')
            ->assertSee('snap-token-123')
            ->assertSee('data-client-key="test-client-key"', false)
            ->assertSee('https://app.sandbox.midtrans.com/snap/snap.js', false);

        $this->assertSame('snap-token-123', $invoice->snap_token);
    }

    public function test_paid_invoice_shows_active_payment_message(): void
    {
        $tenant = User::factory()->create();
        $room = Room::factory()->create();
        $booking = Booking::factory()->active()->for($room)->for($tenant, 'tenant')->create();
        Invoice::factory()->paid()->for($booking)->create();

        $response = $this->actingAs($tenant)->get("/bookings/{$booking->id}");

        $response
            ->assertOk()
            ->assertSee('Pembayaran diterima')
            ->assertDontSee('Bayar sekarang');
    }

    public function test_other_tenant_cannot_view_booking(): void
    {
        $tenant = User::factory()->create();
        $otherTenant = User::factory()->create();
        $booking = Booking::factory()->for($tenant, 'tenant')->create();

        $this->actingAs($otherTenant)
            ->get("/bookings/{$booking->id}")
            ->assertForbidden();
    }

    public function test_owning_owner_can_view_booking_without_payment_button(): void
    {
        config(['services.midtrans.client_key' => 'test-client-key']);

        $owner = User::factory()->owner()->create();
        $property = Property::factory()->for($owner, 'owner')->create();
        $room = Room::factory()->for($property)->create();
        $tenant = User::factory()->create();
        $booking = Booking::factory()->for($room)->for($tenant, 'tenant')->create();
        Invoice::factory()->for($booking)->create(['snap_token' => 'snap-token-123']);

        $response = $this->actingAs($owner)->get("/bookings/{$booking->id}");

        $response
            ->assertOk()
            ->assertSee('Menunggu pembayaran dari penyewa')
            ->assertDontSee('Bayar sekarang');
    }

    public function test_non_owning_owner_cannot_view_booking(): void
    {
        $owner = User::factory()->owner()->create();
        $otherOwner = User::factory()->owner()->create();
        $property = Property::factory()->for($owner, 'owner')->create();
        $room = Room::factory()->for($property)->create();
        $booking = Booking::factory()->for($room)->create();

        $this->actingAs($otherOwner)
            ->get("/bookings/{$booking->id}")
            ->assertForbidden();
    }

    public function test_guest_cannot_view_booking(): void
    {
        $booking = Booking::factory()->create();

        $this->get("/bookings/{$booking->id}")->assertRedirect('/login');
    }
}
