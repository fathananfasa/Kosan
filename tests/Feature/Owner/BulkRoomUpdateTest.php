<?php

namespace Tests\Feature\Owner;

use App\Models\Booking;
use App\Models\Facility;
use App\Models\Property;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BulkRoomUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_bulk_update_price_of_selected_rooms(): void
    {
        $owner = User::factory()->owner()->create();
        $property = Property::factory()->for($owner, 'owner')->create();
        $first = Room::factory()->for($property)->create(['price_monthly' => 800000]);
        $second = Room::factory()->for($property)->create(['price_monthly' => 900000]);
        $untouched = Room::factory()->for($property)->create(['price_monthly' => 1000000]);

        $this->actingAs($owner)->patch("/owner/properties/{$property->id}/rooms/bulk", [
            'room_ids' => [$first->id, $second->id],
            'price_monthly' => 1500000,
            'facilities_action' => 'none',
        ])->assertRedirect(route('owner.properties.rooms.index', $property, absolute: false));

        $this->assertSame(1500000, $first->fresh()->price_monthly);
        $this->assertSame(1500000, $second->fresh()->price_monthly);
        $this->assertNotSame(1500000, $untouched->fresh()->price_monthly);
    }

    public function test_owner_can_add_and_remove_facilities_in_bulk(): void
    {
        $owner = User::factory()->owner()->create();
        $property = Property::factory()->for($owner, 'owner')->create();
        $room = Room::factory()->for($property)->create();
        $ac = Facility::factory()->create();
        $wifi = Facility::factory()->create();
        $room->facilities()->sync([$ac->id]);

        $this->actingAs($owner)->patch("/owner/properties/{$property->id}/rooms/bulk", [
            'room_ids' => [$room->id],
            'facilities_action' => 'add',
            'facilities' => [$wifi->id],
        ])->assertRedirect();

        $this->assertEqualsCanonicalizing([$ac->id, $wifi->id], $room->fresh()->facilities->pluck('id')->all());

        $this->actingAs($owner)->patch("/owner/properties/{$property->id}/rooms/bulk", [
            'room_ids' => [$room->id],
            'facilities_action' => 'remove',
            'facilities' => [$ac->id],
        ])->assertRedirect();

        $this->assertSame([$wifi->id], $room->fresh()->facilities->pluck('id')->all());
    }

    public function test_owner_cannot_bulk_update_rooms_of_another_property(): void
    {
        $owner = User::factory()->owner()->create();
        $property = Property::factory()->for($owner, 'owner')->create();
        $foreign = Room::factory()->create(['price_monthly' => 500000]);

        $this->actingAs($owner)->patch("/owner/properties/{$property->id}/rooms/bulk", [
            'room_ids' => [$foreign->id],
            'price_monthly' => 9999999,
            'facilities_action' => 'none',
        ])->assertSessionHasErrors('room_ids');

        $this->assertSame(500000, $foreign->fresh()->price_monthly);
    }

    public function test_bulk_price_update_does_not_change_existing_booking_snapshot(): void
    {
        $owner = User::factory()->owner()->create();
        $property = Property::factory()->for($owner, 'owner')->create();
        $room = Room::factory()->for($property)->create(['price_monthly' => 800000]);
        $booking = Booking::factory()->for($room)->create(['price_monthly' => 800000]);

        $this->actingAs($owner)->patch("/owner/properties/{$property->id}/rooms/bulk", [
            'room_ids' => [$room->id],
            'price_monthly' => 1500000,
            'facilities_action' => 'none',
        ]);

        $this->assertSame(1500000, $room->fresh()->price_monthly);
        $this->assertSame(800000, $booking->fresh()->price_monthly);
    }
}
