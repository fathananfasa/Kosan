<?php

namespace Tests\Feature;

use App\Models\Facility;
use Database\Seeders\FacilitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FacilitySeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_the_master_facilities(): void
    {
        $this->seed(FacilitySeeder::class);

        $expected = [
            'AC',
            'Kamar mandi dalam',
            'WiFi',
            'Kasur',
            'Lemari',
            'Meja',
            'Dapur',
            'Parkir motor',
            'Parkir mobil',
            'Listrik termasuk',
        ];

        $this->assertSame(10, Facility::count());
        foreach ($expected as $name) {
            $this->assertDatabaseHas('facilities', ['name' => $name]);
        }
    }

    public function test_seeder_is_idempotent(): void
    {
        $this->seed(FacilitySeeder::class);
        $this->seed(FacilitySeeder::class);

        $this->assertSame(10, Facility::count());
    }
}
