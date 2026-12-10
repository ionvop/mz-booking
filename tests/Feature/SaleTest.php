<?php

use App\Enums\AuditAction;
use App\Enums\PaymentMethod;
use App\Models\AuditLog;
use App\Models\PosSale;
use App\Models\Product;
use App\Models\User;
use Inertia\Testing\AssertableInertia;

function salePayload(array $items, array $overrides = []): array
{
    return array_merge([
        'customer_name' => 'Walk-in customer',
        'payment_method' => PaymentMethod::Cash->value,
        'items' => $items,
    ], $overrides);
}

test('sale_requires_at_least_one_item', function () {
    $staff = User::factory()->staff()->create();

    $this->actingAs($staff)
        ->post(route('pos.sales.store'), salePayload([]))
        ->assertSessionHasErrors('items');

    expect(PosSale::query()->count())->toBe(0);
});

test('sale_computes_total_server_side', function () {
    $staff = User::factory()->staff()->create();
    $drink = Product::factory()->create(['name' => 'Iced tea', 'price' => 45.50]);
    $rental = Product::factory()->create(['name' => 'Racket rental', 'price' => 120]);

    $this->actingAs($staff)
        ->post(route('pos.sales.store'), salePayload([
            ['product_id' => $drink->id, 'quantity' => 2],
            ['product_id' => $rental->id, 'quantity' => 3],
        ]))
        ->assertRedirect()
        ->assertSessionHas('sale.created');

    $this->assertDatabaseHas('pos_sales', [
        'staff_user_id' => $staff->id,
        'customer_name' => 'Walk-in customer',
        'payment_method' => PaymentMethod::Cash->value,
        'total' => 451,
    ]);

    $sale = PosSale::query()->firstOrFail();

    expect($sale->items)->toHaveCount(2)
        ->and((float) PosSale::query()->sum('total'))->toBe(451.0);

    $audit = AuditLog::query()->firstOrFail();

    expect($audit->action)->toBe(AuditAction::SaleRecorded)
        ->and($audit->actor_id)->toBe($staff->id)
        ->and($audit->subject_type)->toBe($sale->getMorphClass())
        ->and($audit->subject_id)->toBe($sale->id)
        ->and($audit->after['total'])->toBe(451);
});

test('sale_ignores_client_supplied_prices', function () {
    $staff = User::factory()->staff()->create();
    $product = Product::factory()->create(['name' => 'Sports drink', 'price' => 55]);

    $this->actingAs($staff)
        ->post(route('pos.sales.store'), [
            'customer_name' => null,
            'payment_method' => PaymentMethod::GCash->value,
            'total' => 1,
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 2,
                    'price' => 1,
                    'unit_price' => 1,
                    'total' => 1,
                ],
            ],
        ])
        ->assertRedirect();

    $sale = PosSale::query()->firstOrFail();

    expect((float) $sale->total)->toBe(110.0)
        ->and((float) $sale->items->firstOrFail()->unit_price)->toBe(55.0);
});

test('sale_snapshots_product_name_and_price', function () {
    $staff = User::factory()->staff()->create();
    $product = Product::factory()->create(['name' => 'Original name', 'price' => 80]);

    $this->actingAs($staff)
        ->post(route('pos.sales.store'), salePayload([
            ['product_id' => $product->id, 'quantity' => 1],
        ]))
        ->assertRedirect();

    $product->update(['name' => 'Renamed product', 'price' => 999]);

    $item = PosSale::query()->firstOrFail()->items->firstOrFail();

    expect($item->product_name)->toBe('Original name')
        ->and((float) $item->unit_price)->toBe(80.0)
        ->and($item->product_id)->toBe($product->id);
});

test('sale_rejects_hidden_product', function () {
    $staff = User::factory()->staff()->create();
    $hidden = Product::factory()->inactive()->create(['name' => 'Hidden item', 'price' => 10]);

    $this->actingAs($staff)
        ->post(route('pos.sales.store'), salePayload([
            ['product_id' => $hidden->id, 'quantity' => 1],
        ]))
        ->assertSessionHasErrors('items.0.product_id');

    expect(PosSale::query()->count())->toBe(0);
});

test('sale_requires_valid_payment_method', function () {
    $staff = User::factory()->staff()->create();
    $product = Product::factory()->create(['price' => 20]);
    $items = [['product_id' => $product->id, 'quantity' => 1]];

    $this->actingAs($staff)
        ->post(route('pos.sales.store'), salePayload($items, ['payment_method' => '']))
        ->assertSessionHasErrors('payment_method');

    $this->actingAs($staff)
        ->post(route('pos.sales.store'), salePayload($items, ['payment_method' => 'Bitcoin']))
        ->assertSessionHasErrors('payment_method');

    expect(PosSale::query()->count())->toBe(0);
});

test('member_cannot_create_sale', function () {
    $member = User::factory()->create();
    $product = Product::factory()->create(['price' => 20]);

    $this->actingAs($member)
        ->post(route('pos.sales.store'), salePayload([
            ['product_id' => $product->id, 'quantity' => 1],
        ]))
        ->assertForbidden();

    expect(PosSale::query()->count())->toBe(0);
});

test('pos_index_shows_catalogue_and_recent_sales_to_staff', function () {
    $staff = User::factory()->staff()->create();
    $active = Product::factory()->create(['name' => 'Active product', 'category' => 'Drinks', 'active' => true]);
    Product::factory()->inactive()->create(['name' => 'Hidden product', 'category' => 'Drinks']);
    $sale = PosSale::factory()
        ->withoutAfterCreating()
        ->create(['staff_user_id' => $staff->id, 'total' => 75]);
    $sale->items()->create([
        'product_id' => $active->id,
        'product_name' => $active->name,
        'unit_price' => $active->price,
        'quantity' => 1,
    ]);

    $this->actingAs($staff)
        ->get(route('pos.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('pos/Index')
            ->where('products.0.name', 'Active product')
            ->where('products.0.active', true)
            ->where('sales.data.0.id', $sale->id)
            ->where('sales.data.0.total', 75)
            ->has('sales.data.0.items', 1)
            ->etc()
        );
});
