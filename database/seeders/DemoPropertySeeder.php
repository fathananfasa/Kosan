<?php

namespace Database\Seeders;

use App\Enums\GenderType;
use App\Enums\PropertyType;
use App\Enums\RoomStatus;
use App\Enums\UserRole;
use App\Models\Facility;
use App\Models\Property;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoPropertySeeder extends Seeder
{
    /**
     * Kasus PRD §7.1: satu kos, 15 kamar, 3 kombinasi harga.
     */
    public function run(): void
    {
        $this->call(FacilitySeeder::class);

        $owner = User::firstOrCreate(
            ['email' => 'owner@demo.test'],
            [
                'name' => 'Pemilik Demo',
                'phone' => '081200000000',
                'role' => UserRole::Owner,
                'password' => 'password',
            ],
        );

        if ($owner->email_verified_at === null) {
            $owner->forceFill(['email_verified_at' => now()])->save();
        }

        $property = Property::updateOrCreate(
            ['slug' => 'kos-demo-melati'],
            [
                'owner_id' => $owner->id,
                'name' => 'Kos Demo Melati',
                'type' => PropertyType::Kos,
                'gender_type' => GenderType::Campur,
                'description' => 'Kos demo dengan tiga kelompok harga sesuai PRD §7.1.',
                'address' => 'Jl. Melati No. 15',
                'city' => 'Bandung',
                'district' => 'Coblong',
                'latitude' => -6.8900000,
                'longitude' => 107.6100000,
                'contact_whatsapp' => '081200000000',
                'is_published' => true,
            ],
        );

        $facilityIds = Facility::whereIn('name', ['AC', 'Kamar mandi dalam'])
            ->pluck('id', 'name');

        $groups = [
            ['prefix' => 'A', 'price' => 800000, 'facilities' => []],
            ['prefix' => 'B', 'price' => 1100000, 'facilities' => ['Kamar mandi dalam']],
            ['prefix' => 'C', 'price' => 1500000, 'facilities' => ['AC', 'Kamar mandi dalam']],
        ];

        foreach ($groups as $group) {
            for ($number = 1; $number <= 5; $number++) {
                $room = Room::updateOrCreate(
                    [
                        'property_id' => $property->id,
                        'name' => $group['prefix'].' '.$number,
                    ],
                    [
                        'price_monthly' => $group['price'],
                        'size_m2' => 12,
                        'description' => 'Kamar '.$group['prefix'].' '.$number,
                        'status' => RoomStatus::Available,
                    ],
                );

                $room->facilities()->sync(
                    collect($group['facilities'])->map(fn (string $name) => $facilityIds[$name])->all(),
                );
            }
        }
    }
}
