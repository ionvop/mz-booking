<?php

use App\Enums\Sport;
use App\Models\Product;
use App\Models\Setting;
use Database\Seeders\ReferenceDataSeeder;

test('reference_seeder_creates_six_products', function () {
    $this->seed(ReferenceDataSeeder::class);

    expect(Product::count())->toBe(6)
        ->and(Product::where('name', 'Bottled water')->firstOrFail()->category)->toBe('Drinks')
        ->and((float) Product::where('name', 'Bottled water')->firstOrFail()->price)->toBe(35.0)
        ->and(Product::where('name', 'Sports towel')->firstOrFail()->category)->toBe('Accessories')
        ->and((float) Product::where('name', 'Sports towel')->firstOrFail()->price)->toBe(180.0)
        ->and(Product::where('name', 'Replacement grip')->firstOrFail()->category)->toBe('Accessories')
        ->and((float) Product::where('name', 'Replacement grip')->firstOrFail()->price)->toBe(120.0)
        ->and(Product::where('name', 'Pickleball paddle rent')->firstOrFail()->category)->toBe('Rentals')
        ->and((float) Product::where('name', 'Pickleball paddle rent')->firstOrFail()->price)->toBe(150.0)
        ->and(Product::where('name', 'Badminton racket rent')->firstOrFail()->category)->toBe('Rentals')
        ->and((float) Product::where('name', 'Badminton racket rent')->firstOrFail()->price)->toBe(150.0)
        ->and(Product::where('name', 'Shuttlecock tube')->firstOrFail()->category)->toBe('Equipment')
        ->and((float) Product::where('name', 'Shuttlecock tube')->firstOrFail()->price)->toBe(280.0);
});

test('reference_seeder_sets_default_rates', function () {
    $this->seed(ReferenceDataSeeder::class);

    expect(Setting::get(Sport::Badminton->rateSettingKey()))->toBe(170)
        ->and(Setting::get(Sport::Pickleball->rateSettingKey()))->toBe(180)
        ->and(Setting::get(Sport::Badminton->closedCourtsSettingKey()))->toBe([])
        ->and(Setting::get(Sport::Pickleball->closedCourtsSettingKey()))->toBe([]);
});
