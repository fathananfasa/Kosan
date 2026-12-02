<?php

namespace Tests\Feature\Owner;

use App\Enums\RoomStatus;
use App\Models\Booking;
use App\Models\Facility;
use App\Models\Invoice;
use App\Models\Property;
use App\Models\Room;
use App\Models\RoomPhoto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RoomTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'A 1',
            'price_monthly' => 800000,
            'size_m2' => 12,
            'description' => 'Kamar ekonomis.',
            'status' => 'available',
        ], $overrides);
    }

    public function test_owner_can_create_room_with_facilities_and_photos(): void
    {
        Storage::fake('public');
        $owner = User::factory()->owner()->create();
        $property = Property::factory()->for($owner, 'owner')->create();
        $ac = Facility::factory()->create(['name' => 'AC']);
        $wifi = Facility::factory()->create(['name' => 'WiFi']);

        $response = $this->actingAs($owner)->post("/owner/properties/{$property->id}/rooms", [
            ...$this->payload(),
            'facilities' => [$ac->id, $wifi->id],
            'photos' => [
                UploadedFile::fake()->image('depan.jpg', 800, 600),
                UploadedFile::fake()->image('dalam.png', 800, 600),
            ],
        ]);

        $response->assertRedirect(route('owner.properties.rooms.index', $property, absolute: false));

        $room = Room::sole();
        $this->assertSame(RoomStatus::Available, $room->status);
        $this->assertSame(800000, $room->price_monthly);
        $this->assertCount(2, $room->facilities);
        $this->assertCount(2, $room->photos);
        foreach ($room->photos as $photo) {
            Storage::disk('public')->assertExists($photo->path);
        }
    }

    public function test_room_name_must_be_unique_within_property(): void
    {
        $owner = User::factory()->owner()->create();
        $property = Property::factory()->for($owner, 'owner')->create();
        Room::factory()->for($property)->create(['name' => 'A 1']);

        $this->actingAs($owner)
            ->post("/owner/properties/{$property->id}/rooms", $this->payload(['name' => 'A 1']))
            ->assertSessionHasErrors('name');

        $this->assertSame(1, Room::count());
    }

    public function test_owner_cannot_add_room_to_another_owners_property(): void
    {
        $owner = User::factory()->owner()->create();
        $foreign = Property::factory()->create();

        $this->actingAs($owner)
            ->post("/owner/properties/{$foreign->id}/rooms", $this->payload())
            ->assertForbidden();

        $this->assertSame(0, Room::count());
    }

    public function test_owner_cannot_edit_another_owners_room(): void
    {
        $owner = User::factory()->owner()->create();
        $foreign = Room::factory()->create();

        $this->actingAs($owner)
            ->put("/owner/properties/{$foreign->property_id}/rooms/{$foreign->id}", $this->payload(['name' => 'Diretas']))
            ->assertForbidden();

        $this->assertNotSame('Diretas', $foreign->fresh()->name);
    }

    public function test_room_with_live_booking_cannot_be_deleted(): void
    {
        $owner = User::factory()->owner()->create();
        $property = Property::factory()->for($owner, 'owner')->create();
        $room = Room::factory()->for($property)->create();
        Booking::factory()->for($room)->create();

        $this->actingAs($owner)
            ->delete("/owner/properties/{$property->id}/rooms/{$room->id}")
            ->assertSessionHasErrors('room');

        $this->assertDatabaseHas('rooms', ['id' => $room->id]);
    }

    public function test_room_with_ended_booking_history_cannot_be_deleted(): void
    {
        $owner = User::factory()->owner()->create();
        $property = Property::factory()->for($owner, 'owner')->create();
        $room = Room::factory()->for($property)->create();
        $booking = Booking::factory()->for($room)->ended()->create();
        $invoice = Invoice::factory()->for($booking)->create();

        $this->actingAs($owner)
            ->delete("/owner/properties/{$property->id}/rooms/{$room->id}")
            ->assertSessionHasErrors('room');

        $this->assertDatabaseHas('rooms', ['id' => $room->id]);
        $this->assertDatabaseHas('bookings', ['id' => $booking->id]);
        $this->assertDatabaseHas('invoices', ['id' => $invoice->id]);
    }

    public function test_owner_can_delete_room_and_its_photos(): void
    {
        Storage::fake('public');
        $owner = User::factory()->owner()->create();
        $property = Property::factory()->for($owner, 'owner')->create();
        $room = Room::factory()->for($property)->create();
        Storage::disk('public')->put('rooms/foto.jpg', 'x');
        $photo = RoomPhoto::factory()->for($room)->create(['path' => 'rooms/foto.jpg']);

        $this->actingAs($owner)
            ->delete("/owner/properties/{$property->id}/rooms/{$room->id}")
            ->assertRedirect(route('owner.properties.rooms.index', $property, absolute: false));

        $this->assertDatabaseMissing('rooms', ['id' => $room->id]);
        Storage::disk('public')->assertMissing($photo->path);
    }

    public function test_photo_must_be_valid_image_with_size_limit(): void
    {
        Storage::fake('public');
        $owner = User::factory()->owner()->create();
        $property = Property::factory()->for($owner, 'owner')->create();

        $this->actingAs($owner)
            ->post("/owner/properties/{$property->id}/rooms", [
                ...$this->payload(),
                'photos' => [UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf')],
            ])
            ->assertSessionHasErrors('photos.0');

        $this->assertSame(0, Room::count());
    }

    public function test_owner_can_delete_a_room_photo(): void
    {
        Storage::fake('public');
        $owner = User::factory()->owner()->create();
        $property = Property::factory()->for($owner, 'owner')->create();
        $room = Room::factory()->for($property)->create();
        Storage::disk('public')->put('rooms/foto.jpg', 'x');
        $photo = RoomPhoto::factory()->for($room)->create(['path' => 'rooms/foto.jpg']);

        $this->actingAs($owner)
            ->delete("/owner/properties/{$property->id}/rooms/{$room->id}/photos/{$photo->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('room_photos', ['id' => $photo->id]);
        Storage::disk('public')->assertMissing('rooms/foto.jpg');
    }

    public function test_owner_cannot_delete_a_photo_from_another_owners_room(): void
    {
        Storage::fake('public');
        $owner = User::factory()->owner()->create();
        $foreignRoom = Room::factory()->create();
        Storage::disk('public')->put('rooms/foto.jpg', 'x');
        $photo = RoomPhoto::factory()->for($foreignRoom)->create(['path' => 'rooms/foto.jpg']);

        $this->actingAs($owner)
            ->delete("/owner/properties/{$foreignRoom->property_id}/rooms/{$foreignRoom->id}/photos/{$photo->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('room_photos', ['id' => $photo->id]);
        Storage::disk('public')->assertExists('rooms/foto.jpg');
    }
}
