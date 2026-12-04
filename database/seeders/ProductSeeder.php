<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the six reference catalogue products.
     */
    public function run(): void
    {
        $products = [
            ['name' => 'Bottled water', 'category' => 'Drinks', 'price' => 35],
            ['name' => 'Sports towel', 'category' => 'Accessories', 'price' => 180],
            ['name' => 'Replacement grip', 'category' => 'Accessories', 'price' => 120],
            ['name' => 'Pickleball paddle rent', 'category' => 'Rentals', 'price' => 150],
            ['name' => 'Badminton racket rent', 'category' => 'Rentals', 'price' => 150],
            ['name' => 'Shuttlecock tube', 'category' => 'Equipment', 'price' => 280],
        ];

        foreach ($products as $product) {
            Product::factory()->create($product);
        }
    }
}
