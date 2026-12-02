<?php

namespace Database\Seeders;

use App\Models\Facility;
use Illuminate\Database\Seeder;

class FacilitySeeder extends Seeder
{
    /**
     * Master fasilitas sesuai PRD §12 M1.
     *
     * @var array<int, array{name: string, icon: string}>
     */
    private array $facilities = [
        ['name' => 'AC', 'icon' => 'heroicon-o-wind'],
        ['name' => 'Kamar mandi dalam', 'icon' => 'heroicon-o-home-modern'],
        ['name' => 'WiFi', 'icon' => 'heroicon-o-wifi'],
        ['name' => 'Kasur', 'icon' => 'heroicon-o-sparkles'],
        ['name' => 'Lemari', 'icon' => 'heroicon-o-rectangle-stack'],
        ['name' => 'Meja', 'icon' => 'heroicon-o-table-cells'],
        ['name' => 'Dapur', 'icon' => 'heroicon-o-fire'],
        ['name' => 'Parkir motor', 'icon' => 'heroicon-o-truck'],
        ['name' => 'Parkir mobil', 'icon' => 'heroicon-o-truck'],
        ['name' => 'Listrik termasuk', 'icon' => 'heroicon-o-bolt'],
    ];

    public function run(): void
    {
        foreach ($this->facilities as $facility) {
            Facility::updateOrCreate(
                ['name' => $facility['name']],
                ['icon' => $facility['icon']],
            );
        }
    }
}
