<?php

namespace Tests\Feature\Catalog;

use App\Models\Property;
use App\Models\RoomPhoto;
use Database\Seeders\DemoPropertySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PropertyDetailTest extends TestCase
{
    use RefreshDatabase;

    private function seedDemo(): Property
    {
        $this->seed(DemoPropertySeeder::class);

        return Property::where('slug', 'kos-demo-melati')->firstOrFail();
    }

    public function test_unpublished_property_detail_is_not_found(): void
    {
        $property = Property::factory()->unpublished()->create();

        $this->get('/kos/'.$property->slug)->assertNotFound();
    }

    public function test_detail_groups_rooms_by_price_and_facilities(): void
    {
        $this->seedDemo();

        $this->get('/kos/kos-demo-melati')
            ->assertOk()
            ->assertSee('Kamar mandi luar')
            ->assertSee('Rp 800.000')
            ->assertSee('Kamar mandi dalam')
            ->assertSee('Rp 1.100.000')
            ->assertSee('Kamar mandi dalam + AC')
            ->assertSee('Rp 1.500.000')
            ->assertSee('5 dari 5 tersedia');
    }

    public function test_occupied_room_reduces_group_availability(): void
    {
        $property = $this->seedDemo();
        $property->rooms()->where('name', 'A 1')->update(['status' => 'occupied']);

        $this->get('/kos/kos-demo-melati')
            ->assertOk()
            ->assertSee('4 dari 5 tersedia')
            ->assertSee('Kamar A 1')
            ->assertSee('Terisi');
    }

    public function test_whatsapp_link_is_normalized_to_international_format(): void
    {
        $property = $this->seedDemo();
        $property->update(['contact_whatsapp' => '0812-0000-0000']);

        $this->get('/kos/kos-demo-melati')
            ->assertOk()
            ->assertSee('https://wa.me/6281200000000', false);
    }

    public function test_detail_exposes_map_coordinates_for_leaflet(): void
    {
        $this->seedDemo();

        $this->get('/kos/kos-demo-melati')
            ->assertOk()
            ->assertSee('data-latitude="-6.89"', false)
            ->assertSee('data-longitude="107.61"', false)
            ->assertSee('leaflet', false);
    }

    public function test_detail_gallery_shows_room_photos(): void
    {
        Storage::fake('public');
        $property = $this->seedDemo();
        $room = $property->rooms()->where('name', 'C 1')->firstOrFail();
        Storage::disk('public')->put('rooms/kos-demo.jpg', 'image');
        RoomPhoto::factory()->for($room)->create(['path' => 'rooms/kos-demo.jpg']);

        $this->get('/kos/kos-demo-melati')
            ->assertOk()
            ->assertSee(Storage::disk('public')->url('rooms/kos-demo.jpg'), false);
    }
}
