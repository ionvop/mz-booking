<?php

namespace Database\Seeders;

use App\Enums\Sport;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ReferenceDataSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * The six fixed catalogue products from the reference application.
     *
     * @var list<array{name: string, category: string, price: int}>
     */
    private const PRODUCTS = [
        ['name' => 'Bottled water', 'category' => 'Drinks', 'price' => 35],
        ['name' => 'Sports towel', 'category' => 'Accessories', 'price' => 180],
        ['name' => 'Replacement grip', 'category' => 'Accessories', 'price' => 120],
        ['name' => 'Pickleball paddle rent', 'category' => 'Rentals', 'price' => 150],
        ['name' => 'Badminton racket rent', 'category' => 'Rentals', 'price' => 150],
        ['name' => 'Shuttlecock tube', 'category' => 'Equipment', 'price' => 280],
    ];

    /**
     * Seed configurable settings and fixed reference data.
     */
    public function run(): void
    {
        foreach (Sport::cases() as $sport) {
            Setting::set($sport->rateSettingKey(), $sport->defaultRate());
            Setting::set($sport->closedCourtsSettingKey(), []);
        }

        foreach (self::PRODUCTS as $product) {
            Product::updateOrCreate(['name' => $product['name']], [
                'category' => $product['category'],
                'price' => $product['price'],
                'active' => true,
            ]);
        }
    }
}
