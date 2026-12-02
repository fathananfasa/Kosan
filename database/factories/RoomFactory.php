<?php

namespace Database\Factories;

use App\Enums\RoomStatus;
use App\Models\Property;
use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Room>
 */
class RoomFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'property_id' => Property::factory(),
            'name' => 'Kamar '.fake()->numerify('##').'-'.fake()->lexify('???'),
            'price_monthly' => fake()->numberBetween(5, 30) * 100000,
            'size_m2' => fake()->numberBetween(9, 30),
            'description' => fake()->sentence(),
            'status' => RoomStatus::Available,
        ];
    }

    public function occupied(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => RoomStatus::Occupied,
        ]);
    }

    public function maintenance(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => RoomStatus::Maintenance,
        ]);
    }
}
