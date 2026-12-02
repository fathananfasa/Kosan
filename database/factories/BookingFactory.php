<?php

namespace Database\Factories;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'room_id' => Room::factory(),
            'tenant_id' => User::factory()->tenant(),
            'status' => BookingStatus::Pending,
            'price_monthly' => fake()->numberBetween(5, 30) * 100000,
            'start_date' => now()->addDays(3)->toDateString(),
            'next_billing_date' => null,
        ];
    }

    public function active(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => BookingStatus::Active,
            'next_billing_date' => now()->addMonthNoOverflow()->toDateString(),
        ]);
    }

    public function ended(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => BookingStatus::Ended,
            'ended_at' => now(),
        ]);
    }
}
