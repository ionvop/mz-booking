<?php

namespace Database\Seeders;

use App\Enums\PaymentMethod;
use App\Models\PosSale;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class PosSaleSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed a handful of historical sales with snapshot line items.
     */
    public function run(): void
    {
        PosSale::factory()
            ->count(5)
            ->sequence(
                fn () => ['payment_method' => PaymentMethod::Cash],
                fn () => ['payment_method' => PaymentMethod::GCash],
                fn () => ['payment_method' => PaymentMethod::Card],
                fn () => ['payment_method' => PaymentMethod::Cash],
                fn () => ['payment_method' => PaymentMethod::GCash],
            )
            ->create();
    }
}
