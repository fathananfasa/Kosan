<?php

namespace Tests\Feature\Schema;

use App\Enums\GenderType;
use App\Enums\PropertyType;
use App\Enums\RoomStatus;
use App\Models\Facility;
use App\Models\Property;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoomSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_property_and_room_relationship_with_casts(): void
    {
        $owner = User::factory()->owner()->create();
        $property = Property::factory()->for($owner, 'owner')->create([
            'type' => PropertyType::Kos,
            'gender_type' => GenderType::Campur,
        ]);
        $room = Room::factory()->for($property)->create([
            'name' => 'A 1',
            'price_monthly' => 800000,
        ]);

        $fresh = $room->fresh();

        $this->assertTrue($property->rooms->contains($room));
        $this->assertSame(800000, $fresh->price_monthly);
        $this->assertSame(RoomStatus::Available, $fresh->status);
        $this->assertSame(PropertyType::Kos, $property->fresh()->type);
        $this->assertSame(GenderType::Campur, $property->fresh()->gender_type);
    }

    public function test_room_name_must_be_unique_per_property(): void
    {
        $property = Property::factory()->create();
        Room::factory()->for($property)->create(['name' => 'A 1']);

        $this->expectException(QueryException::class);

        Room::factory()->for($property)->create(['name' => 'A 1']);
    }

    public function test_same_room_name_allowed_in_different_properties(): void
    {
        $first = Room::factory()->create(['name' => 'A 1']);
        $second = Room::factory()->create(['name' => 'A 1']);

        $this->assertNotSame($first->property_id, $second->property_id);
        $this->assertDatabaseCount('rooms', 2);
    }

    public function test_room_can_have_facilities_and_photos(): void
    {
        $room = Room::factory()->create();
        $facility = Facility::factory()->create(['name' => 'AC']);

        $room->facilities()->attach($facility);
        $room->photos()->create(['path' => 'rooms/photo.jpg', 'sort' => 1]);

        $this->assertTrue($room->fresh()->facilities->contains($facility));
        $this->assertSame(1, $room->fresh()->photos->count());
    }
}
