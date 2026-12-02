<?php

namespace Database\Factories;

use App\Enums\InvoiceStatus;
use App\Models\Booking;
use App\Models\Invoice;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = now()->addDays(3)->startOfDay();
        $end = $start->copy()->addMonthNoOverflow();

        return [
            'booking_id' => Booking::factory(),
            'order_id' => 'INV-'.Str::upper(Str::random(12)),
            'amount' => fake()->numberBetween(5, 30) * 100000,
            'period_start' => $start->toDateString(),
            'period_end' => $end->toDateString(),
            'due_date' => $start->toDateString(),
            'status' => InvoiceStatus::Unpaid,
        ];
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => InvoiceStatus::Paid,
            'paid_at' => now(),
        ]);
    }
}
