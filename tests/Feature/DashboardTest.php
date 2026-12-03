<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Models\Booking;
use App\Models\Invoice;
use App\Models\Property;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_dashboard_links_to_property_management(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Properti Saya')
            ->assertSee('Kelola properti dan kamar');
    }

    public function test_owner_dashboard_shows_active_tenant_and_next_invoice(): void
    {
        $owner = User::factory()->owner()->create();
        $property = Property::factory()->create(['owner_id' => $owner->id]);
        $room = Room::factory()->create(['property_id' => $property->id, 'name' => 'A 1']);
        $booking = Booking::factory()->active()->create([
            'room_id' => $room->id,
            'next_billing_date' => '2026-04-01',
        ]);
        Invoice::factory()->create([
            'booking_id' => $booking->id,
            'due_date' => '2026-04-01',
            'status' => InvoiceStatus::Unpaid,
        ]);

        $this->actingAs($owner)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Penyewa aktif')
            ->assertSee($booking->tenant->name)
            ->assertSee('A 1')
            ->assertSee('Belum dibayar');
    }

    public function test_owner_dashboard_does_not_show_other_owner_booking(): void
    {
        $owner = User::factory()->owner()->create();
        $otherOwner = User::factory()->owner()->create();
        $property = Property::factory()->create(['owner_id' => $otherOwner->id]);
        $room = Room::factory()->create(['property_id' => $property->id]);
        Booking::factory()->active()->create(['room_id' => $room->id]);

        $this->actingAs($owner)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Penyewa aktif')
            ->assertDontSee('Menunggu pembayaran');
    }

    public function test_tenant_dashboard_does_not_show_owner_menu(): void
    {
        $tenant = User::factory()->tenant()->create();

        $this->actingAs($tenant)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Buka Katalog')
            ->assertDontSee('Kelola properti dan kamar');
    }

    public function test_admin_dashboard_can_be_rendered(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/dashboard')->assertOk()->assertSee('Dasbor');
    }
}
