<?php

namespace Tests\Feature\Catalog;

use App\Models\Facility;
use App\Models\Property;
use App\Models\Room;
use App\Models\User;
use Database\Seeders\DemoPropertySeeder;
use Database\Seeders\FacilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    private function seedDemo(): Property
    {
        $this->seed(DemoPropertySeeder::class);

        return Property::where('slug', 'kos-demo-melati')->firstOrFail();
    }

    /**
     * @param  array<int, string>  $names
     */
    private function facilityQuery(array $names): string
    {
        $ids = Facility::whereIn('name', $names)->orderBy('name')->pluck('id');

        return collect($ids)
            ->map(fn (int $id) => 'facilities[]='.$id)
            ->implode('&');
    }

    public function test_only_published_properties_are_listed(): void
    {
        $this->seedDemo();
        Property::factory()->unpublished()->create(['name' => 'Kos Rahasia']);

        $this->get('/')
            ->assertOk()
            ->assertSee('Kos Demo Melati')
            ->assertDontSee('Kos Rahasia');
    }

    public function test_catalog_shows_starting_price_and_available_rooms_without_filters(): void
    {
        $this->seedDemo();

        $this->get('/')
            ->assertOk()
            ->assertSee('Mulai dari Rp 800.000')
            ->assertSee('>15 kamar tersedia', false);
    }

    public function test_facility_filter_uses_price_of_matching_rooms_only(): void
    {
        $this->seedDemo();

        $this->get('/?'.$this->facilityQuery(['AC']))
            ->assertOk()
            ->assertSee('Kos Demo Melati')
            ->assertSee('Mulai dari Rp 1.500.000')
            ->assertSee('>5 kamar tersedia', false)
            ->assertDontSee('15 kamar tersedia');
    }

    public function test_facility_filter_with_max_price_hides_property_without_matching_room(): void
    {
        $this->seedDemo();

        $this->get('/?'.$this->facilityQuery(['AC']).'&max_price=1200000')
            ->assertOk()
            ->assertDontSee('Kos Demo Melati');
    }

    public function test_price_filter_recalculates_min_price_and_count_from_matching_rooms(): void
    {
        $this->seedDemo();

        $this->get('/?min_price=1000000')
            ->assertOk()
            ->assertSee('Mulai dari Rp 1.100.000')
            ->assertSee('>10 kamar tersedia', false);
    }

    public function test_multiple_facilities_must_exist_on_the_same_room(): void
    {
        $this->seedDemo();
        $property = Property::factory()->create(['name' => 'Kos Fasilitas Terpisah']);
        $ac = Facility::where('name', 'AC')->firstOrFail();
        $wifi = Facility::where('name', 'WiFi')->firstOrFail();

        $acRoom = Room::factory()->for($property)->create(['price_monthly' => 900000]);
        $acRoom->facilities()->attach($ac);

        $wifiRoom = Room::factory()->for($property)->create(['price_monthly' => 950000]);
        $wifiRoom->facilities()->attach($wifi);

        $this->get('/?'.$this->facilityQuery(['AC']))
            ->assertOk()
            ->assertSee('Kos Fasilitas Terpisah');

        $this->get('/?'.$this->facilityQuery(['AC', 'WiFi']))
            ->assertOk()
            ->assertDontSee('Kos Fasilitas Terpisah');
    }

    public function test_fully_occupied_property_is_listed_as_full_without_room_filters(): void
    {
        $property = Property::factory()->create(['name' => 'Kos Penuh']);
        Room::factory()->for($property)->occupied()->create(['price_monthly' => 700000]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Kos Penuh')
            ->assertSee('Penuh');

        $this->get('/?min_price=100000')
            ->assertOk()
            ->assertDontSee('Kos Penuh');
    }

    public function test_city_filter_matches_location(): void
    {
        $bandung = Property::factory()->create(['name' => 'Kos Bandung', 'city' => 'Bandung']);
        Room::factory()->for($bandung)->create();
        $jakarta = Property::factory()->create(['name' => 'Kos Jakarta', 'city' => 'Jakarta']);
        Room::factory()->for($jakarta)->create();

        $this->get('/?city=bandung')
            ->assertOk()
            ->assertSee('Kos Bandung')
            ->assertDontSee('Kos Jakarta');
    }

    public function test_type_and_gender_filters_are_applied(): void
    {
        $kontrakan = Property::factory()->create([
            'name' => 'Kontrakan Putri',
            'type' => 'kontrakan',
            'gender_type' => 'putri',
        ]);
        Room::factory()->for($kontrakan)->create();
        $kos = Property::factory()->create([
            'name' => 'Kos Putra',
            'type' => 'kos',
            'gender_type' => 'putra',
        ]);
        Room::factory()->for($kos)->create();

        $this->get('/?type=kontrakan&gender_type=putri')
            ->assertOk()
            ->assertSee('Kontrakan Putri')
            ->assertDontSee('Kos Putra');
    }

    public function test_catalog_can_be_sorted_by_price(): void
    {
        $cheap = Property::factory()->create(['name' => 'Kos Hemat']);
        Room::factory()->for($cheap)->create(['price_monthly' => 500000]);
        $expensive = Property::factory()->create(['name' => 'Kos Mewah']);
        Room::factory()->for($expensive)->create(['price_monthly' => 2500000]);

        $this->get('/?sort=price_asc')
            ->assertOk()
            ->assertSeeInOrder(['Kos Hemat', 'Kos Mewah']);

        $this->get('/?sort=price_desc')
            ->assertOk()
            ->assertSeeInOrder(['Kos Mewah', 'Kos Hemat']);
    }

    public function test_catalog_defaults_to_newest_first(): void
    {
        Property::factory()->create(['name' => 'Kos Lama', 'created_at' => now()->subDay()]);
        Property::factory()->create(['name' => 'Kos Baru', 'created_at' => now()]);

        $this->get('/')
            ->assertOk()
            ->assertSeeInOrder(['Kos Baru', 'Kos Lama']);
    }

    public function test_authenticated_owner_can_browse_catalog_with_owner_links(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)
            ->get('/')
            ->assertOk()
            ->assertSee('Cari Kos')
            ->assertSee('Properti Saya')
            ->assertSee('Dasbor');
    }

    public function test_price_sort_uses_the_filtered_minimum_price(): void
    {
        $this->seed(FacilitySeeder::class);
        $ac = Facility::where('name', 'AC')->firstOrFail();

        $expensive = Property::factory()->create(['name' => 'Kos AC Mahal']);
        Room::factory()->for($expensive)->create(['price_monthly' => 500000]);
        $expensiveAc = Room::factory()->for($expensive)->create(['price_monthly' => 2000000]);
        $expensiveAc->facilities()->attach($ac);

        $cheap = Property::factory()->create(['name' => 'Kos AC Murah']);
        $cheapAc = Room::factory()->for($cheap)->create(['price_monthly' => 1500000]);
        $cheapAc->facilities()->attach($ac);

        $this->get('/?'.$this->facilityQuery(['AC']).'&sort=price_asc')
            ->assertOk()
            ->assertSeeInOrder(['Kos AC Murah', 'Kos AC Mahal'])
            ->assertSee('Mulai dari Rp 2.000.000');
    }

    public function test_unavailable_rooms_are_excluded_from_min_price_and_count(): void
    {
        $property = Property::factory()->create(['name' => 'Kos Status Kamar']);
        Room::factory()->for($property)->create(['price_monthly' => 900000]);
        Room::factory()->for($property)->occupied()->create(['price_monthly' => 500000]);
        Room::factory()->for($property)->maintenance()->create(['price_monthly' => 400000]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Mulai dari Rp 900.000')
            ->assertSee('>1 kamar tersedia', false);
    }

    public function test_price_sort_puts_full_properties_last(): void
    {
        $available = Property::factory()->create(['name' => 'Kos Tersedia']);
        Room::factory()->for($available)->create(['price_monthly' => 900000]);
        $full = Property::factory()->create(['name' => 'Kos Penuh Sekali']);
        Room::factory()->for($full)->occupied()->create(['price_monthly' => 500000]);

        $this->get('/?sort=price_asc')
            ->assertOk()
            ->assertSeeInOrder(['Kos Tersedia', 'Kos Penuh Sekali']);
    }

    public function test_invalid_price_range_shows_an_indonesian_error(): void
    {
        $this->from('/')
            ->followingRedirects()
            ->get('/?min_price=2000000&max_price=1000000')
            ->assertOk()
            ->assertSee('Harga maksimum harus lebih besar atau sama dengan harga minimum.');
    }

    public function test_catalog_is_paginated(): void
    {
        foreach (range(1, 13) as $index) {
            Property::factory()->create(['name' => 'Kos Halaman '.$index]);
        }

        $firstPage = $this->get('/?sort=price_asc');
        $firstPage->assertOk();
        $this->assertSame(12, substr_count($firstPage->getContent(), 'data-testid="catalog-card"'));

        $this->get('/?sort=price_asc&page=2')
            ->assertOk()
            ->assertSee('Kos Halaman 13')
            ->assertDontSee('Kos Halaman 12');
    }
}
