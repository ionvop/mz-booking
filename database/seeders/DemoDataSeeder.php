<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed production data followed by representative demo records.
     */
    public function run(): void
    {
        $this->call(DatabaseSeeder::class);
        $this->call(BookingSeeder::class);
        $this->call(PosSaleSeeder::class);
        $this->call(AuditLogSeeder::class);
    }
}
