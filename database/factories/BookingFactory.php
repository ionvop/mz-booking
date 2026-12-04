<?php

namespace Database\Factories;

use App\Enums\BookingStatus;
use App\Enums\Sport;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $sport = fake()->randomElement(Sport::cases());

        return [
            'user_id' => User::factory(),
            'customer_name' => fake()->name(),
            'customer_email' => fake()->safeEmail(),
            'sport' => $sport,
            'booking_date' => fake()->dateTimeBetween('+1 day', '+30 days')->format('Y-m-d'),
            'amount' => $sport->defaultRate(),
            'status' => BookingStatus::Pending,
            'receipt_path' => null,
            'receipt_name' => null,
            'block_reason' => null,
        ];
    }

    /**
     * Generate the reserved slots and keep the amount in sync with the slot count.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (Booking $booking): void {
            $slotCount = fake()->numberBetween(1, 3);

            $slots = collect()
                ->range(8, 23)
                ->map(fn (int $hour): string => sprintf('%02d:00', $hour))
                ->crossJoin($booking->sport->courts())
                ->shuffle()
                ->take($slotCount)
                ->map(fn (array $slot): array => [
                    'court' => $slot[1],
                    'time' => $slot[0],
                ])
                ->all();

            $booking->slots()->createMany($slots);

            $booking->update(['amount' => $booking->sport->defaultRate() * $slotCount]);
        });
    }

    /**
     * Indicate that the booking has been confirmed.
     */
    public function confirmed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => BookingStatus::Confirmed,
        ]);
    }

    /**
     * Indicate that the booking has been blocked by staff.
     */
    public function blocked(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => BookingStatus::Blocked,
            'block_reason' => fake()->sentence(),
        ]);
    }

    /**
     * Indicate that the booking has been cancelled.
     */
    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => BookingStatus::Cancelled,
        ]);
    }

    /**
     * Indicate that the booking was made without a user account.
     */
    public function walkIn(): static
    {
        return $this->state(fn (array $attributes) => [
            'user_id' => null,
        ]);
    }
}
