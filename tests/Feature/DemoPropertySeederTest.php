<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Property;
use App\Models\Room;
use App\Models\User;
use Database\Seeders\DemoPropertySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoPropertySeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_builds_the_demo_property_from_prd(): void
    {
        $this->seed(DemoPropertySeeder::class);

        $owner = User::where('role', UserRole::Owner)->sole();
        $property = Property::sole();

        $this->assertSame($owner->id, $property->owner_id);
        $this->assertNotNull($owner->email_verified_at);
        $this->assertTrue($property->is_published);
        $this->assertSame(15, $property->rooms()->count());

        $this->assertRoomGroup($property, ['A 1', 'A 2', 'A 3', 'A 4', 'A 5'], 800000, []);
        $this->assertRoomGroup($property, ['B 1', 'B 2', 'B 3', 'B 4', 'B 5'], 1100000, ['Kamar mandi dalam']);
        $this->assertRoomGroup($property, ['C 1', 'C 2', 'C 3', 'C 4', 'C 5'], 1500000, ['AC', 'Kamar mandi dalam']);
    }

    public function test_seeder_is_idempotent(): void
    {
        $this->seed(DemoPropertySeeder::class);
        $this->seed(DemoPropertySeeder::class);

        $this->assertSame(1, Property::count());
        $this->assertSame(15, Room::count());
    }

    /**
     * @param  array<int, string>  $names
     * @param  array<int, string>  $facilities
     */
    private function assertRoomGroup(Property $property, array $names, int $price, array $facilities): void
    {
        foreach ($names as $name) {
            $room = $property->rooms()->where('name', $name)->sole();

            $this->assertSame($price, $room->price_monthly, "Harga kamar {$name} salah.");
            $this->assertEqualsCanonicalizing(
                $facilities,
                $room->facilities->pluck('name')->sort()->values()->all(),
                "Fasilitas kamar {$name} salah.",
            );
        }
    }
}
