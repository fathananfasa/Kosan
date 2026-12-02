<?php

namespace Tests\Feature\Owner;

use App\Enums\RoomStatus;
use App\Models\Facility;
use App\Models\Property;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BulkRoomTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'prefix' => 'A',
            'start_number' => 1,
            'count' => 5,
            'price_monthly' => 800000,
            'size_m2' => 12,
            'description' => 'Kamar ekonomis.',
        ], $overrides);
    }

    public function test_owner_can_bulk_create_rooms(): void
    {
        $owner = User::factory()->owner()->create();
        $property = Property::factory()->for($owner, 'owner')->create();
        $ac = Facility::factory()->create(['name' => 'AC']);

        $response = $this->actingAs($owner)->post("/owner/properties/{$property->id}/rooms/bulk", [
            ...$this->payload(['count' => 15]),
            'facilities' => [$ac->id],
        ]);

        $response->assertRedirect(route('owner.properties.rooms.index', $property, absolute: false));

        $this->assertSame(15, $property->rooms()->count());
        $this->assertDatabaseHas('rooms', ['property_id' => $property->id, 'name' => 'A 1']);
        $this->assertDatabaseHas('rooms', ['property_id' => $property->id, 'name' => 'A 15']);
        $this->assertSame(15, $property->rooms()->where('status', RoomStatus::Available->value)->count());
        $this->assertSame([$ac->id], $property->rooms()->first()->facilities()->pluck('facilities.id')->all());
    }

    public function test_bulk_create_is_atomic_when_one_name_collides(): void
    {
        $owner = User::factory()->owner()->create();
        $property = Property::factory()->for($owner, 'owner')->create();
        Room::factory()->for($property)->create(['name' => 'A 3']);

        $this->actingAs($owner)
            ->post("/owner/properties/{$property->id}/rooms/bulk", $this->payload(['count' => 5]))
            ->assertSessionHasErrors('count');

        $this->assertSame(1, $property->rooms()->count());
        $this->assertDatabaseMissing('rooms', ['property_id' => $property->id, 'name' => 'A 1']);
    }

    public function test_count_cannot_exceed_fifty(): void
    {
        $owner = User::factory()->owner()->create();
        $property = Property::factory()->for($owner, 'owner')->create();

        $this->actingAs($owner)
            ->post("/owner/properties/{$property->id}/rooms/bulk", $this->payload(['count' => 51]))
            ->assertSessionHasErrors('count');

        $this->assertSame(0, $property->rooms()->count());
    }

    public function test_owner_cannot_bulk_create_in_another_owners_property(): void
    {
        $owner = User::factory()->owner()->create();
        $foreign = Property::factory()->create();

        $this->actingAs($owner)
            ->post("/owner/properties/{$foreign->id}/rooms/bulk", $this->payload())
            ->assertForbidden();

        $this->assertSame(0, $foreign->rooms()->count());
    }

    public function test_bulk_creation_uses_single_space_between_prefix_and_number(): void
    {
        $owner = User::factory()->owner()->create();
        $property = Property::factory()->for($owner, 'owner')->create();

        $this->actingAs($owner)->post("/owner/properties/{$property->id}/rooms/bulk", $this->payload([
            'prefix' => 'Premium',
            'start_number' => 7,
            'count' => 2,
        ]));

        $names = $property->rooms()->orderBy('name')->pluck('name')->all();
        $this->assertSame(['Premium 7', 'Premium 8'], $names);
    }
}
