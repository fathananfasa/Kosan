<?php

namespace Database\Factories;

use App\Enums\GenderType;
use App\Enums\PropertyType;
use App\Models\Property;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Property>
 */
class PropertyFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = 'Kos '.fake()->unique()->streetName();

        return [
            'owner_id' => User::factory()->owner(),
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(6)),
            'type' => PropertyType::Kos,
            'gender_type' => GenderType::Campur,
            'description' => fake()->paragraph(),
            'address' => fake()->streetAddress(),
            'city' => fake()->randomElement(['Bandung', 'Yogyakarta', 'Jakarta', 'Surabaya']),
            'district' => fake()->citySuffix(),
            'latitude' => fake()->latitude(-8.5, -6.0),
            'longitude' => fake()->longitude(105.0, 115.0),
            'contact_whatsapp' => fake()->numerify('08##########'),
            'is_published' => true,
        ];
    }

    public function unpublished(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_published' => false,
        ]);
    }
}
