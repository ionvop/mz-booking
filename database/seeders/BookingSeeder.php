<?php

namespace Database\Seeders;

use App\Enums\Sport;
use App\Models\Booking;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class BookingSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed a realistic mix of bookings across sports and dates.
     */
    public function run(): void
    {
        foreach (Sport::cases() as $sport) {
            Booking::factory()
                ->count(6)
                ->sequence(
                    ['booking_date' => today()->addDay()->toDateString()],
                    ['booking_date' => today()->addDays(2)->toDateString()],
                    ['booking_date' => today()->addDays(3)->toDateString()],
                    ['booking_date' => today()->addDays(5)->toDateString()],
                    ['booking_date' => today()->addDays(7)->toDateString()],
                    ['booking_date' => today()->addDays(10)->toDateString()],
                )
                ->create(['sport' => $sport]);
        }

        Booking::factory()->confirmed()->count(3)->create();
        Booking::factory()->blocked()->count(2)->create();
        Booking::factory()->cancelled()->count(2)->create();
        Booking::factory()->walkIn()->count(3)->create();
    }
}
