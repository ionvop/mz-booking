<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Models\PosSale;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PosSale>
 */
class PosSaleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'staff_user_id' => User::factory(),
            'customer_name' => fake()->name(),
            'payment_method' => fake()->randomElement(PaymentMethod::cases()),
            'total' => 0,
        ];
    }

    /**
     * Generate snapshot line items and keep the total in sync with catalogue prices.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (PosSale $sale): void {
            $total = 0.0;
            $itemCount = fake()->numberBetween(1, 3);

            for ($index = 0; $index < $itemCount; $index++) {
                $product = Product::factory()->create();
                $quantity = fake()->numberBetween(1, 3);

                $sale->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'unit_price' => $product->price,
                    'quantity' => $quantity,
                ]);

                $total += (float) $product->price * $quantity;
            }

            $sale->update(['total' => $total]);
        });
    }

    /**
     * Indicate that the sale has no named customer.
     */
    public function walkIn(): static
    {
        return $this->state(fn (array $attributes): array => [
            'customer_name' => null,
        ]);
    }
}
