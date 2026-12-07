<?php

use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\PosSale;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DemoDataSeeder;

test('demo_seeder_creates_production_and_demo_data', function () {
    $this->seed(DemoDataSeeder::class);

    expect(User::where('role', UserRole::Staff->value)->count())->toBe(1)
        ->and(User::where('role', UserRole::Admin->value)->count())->toBe(1)
        ->and(Product::count())->toBeGreaterThanOrEqual(6)
        ->and(Booking::count())->toBeGreaterThan(0)
        ->and(PosSale::count())->toBe(5);
});
