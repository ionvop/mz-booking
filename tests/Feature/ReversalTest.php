<?php

use App\Enums\PaymentMethod;
use App\Models\PosSale;
use App\Models\Product;
use App\Models\User;
use Inertia\Testing\AssertableInertia;

function reversalSale(array $attributes = []): PosSale
{
    return PosSale::factory()
        ->withoutAfterCreating()
        ->create($attributes);
}

test('sales_history_filters_by_date', function () {
    $staff = User::factory()->staff()->create();
    $matching = reversalSale([
        'staff_user_id' => $staff->id,
        'total' => 120,
        'created_at' => '2026-12-05 10:30:00',
    ]);
    reversalSale([
        'staff_user_id' => $staff->id,
        'total' => 999,
        'created_at' => '2026-12-06 10:30:00',
    ]);

    $this->actingAs($staff)
        ->get(route('pos.index', ['date' => '2026-12-05']))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('pos/Index')
            ->where('date', '2026-12-05')
            ->has('sales.data', 1)
            ->where('sales.data.0.id', $matching->id)
            ->where('sales_total', 120)
            ->etc()
        );
});

test('sales_history_filters_by_viewer_local_date', function () {
    $staff = User::factory()->staff()->create();
    $matching = reversalSale([
        'staff_user_id' => $staff->id,
        'total' => 120,
        'created_at' => '2026-12-31 16:30:00',
    ]);
    reversalSale([
        'staff_user_id' => $staff->id,
        'total' => 999,
        'created_at' => '2026-12-31 15:59:59',
    ]);
    reversalSale([
        'staff_user_id' => $staff->id,
        'total' => 888,
        'created_at' => '2027-01-01 16:00:00',
    ]);

    $this->actingAs($staff)
        ->get(route('pos.index', [
            'date' => '2027-01-01',
            'timezone' => 'Asia/Manila',
        ]))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('pos/Index')
            ->where('date', '2027-01-01')
            ->has('sales.data', 1)
            ->where('sales.data.0.id', $matching->id)
            ->where('sales_total', 120)
            ->etc()
        );
});

test('sales_history_is_paginated_and_filtered', function () {
    $staff = User::factory()->staff()->create();

    for ($index = 0; $index < 12; $index++) {
        reversalSale([
            'staff_user_id' => $staff->id,
            'created_at' => '2026-12-05 10:30:00',
        ]);
    }

    $this->actingAs($staff)
        ->get(route('pos.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('pos/Index')
            ->where('sales.current_page', 1)
            ->where('sales.last_page', 2)
            ->where('sales.total', 12)
            ->has('sales.data', 10)
            ->etc()
        );

    $this->actingAs($staff)
        ->get(route('pos.index', [
            'date' => '2026-12-05',
            'sales_page' => 2,
        ]))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('pos/Index')
            ->where('date', '2026-12-05')
            ->where('sales.current_page', 2)
            ->where('sales.total', 12)
            ->has('sales.data', 2)
            ->etc()
        );
});

test('sales_history_rejects_an_invalid_timezone', function () {
    $staff = User::factory()->staff()->create();

    $this->actingAs($staff)
        ->get(route('pos.index', [
            'date' => '2027-01-01',
            'timezone' => 'not-a-timezone',
        ]))
        ->assertRedirect()
        ->assertSessionHasErrors('timezone');
});

test('sales_history_shows_items_and_staff', function () {
    $staff = User::factory()->staff()->create(['full_name' => 'Ana Reyes']);
    $product = Product::factory()->create(['name' => 'Iced tea', 'price' => 45.50]);
    $sale = reversalSale([
        'staff_user_id' => $staff->id,
        'customer_name' => 'Juan Dela Cruz',
        'payment_method' => PaymentMethod::GCash,
        'total' => 91,
        'created_at' => '2026-12-05 14:15:00',
    ]);
    $sale->items()->create([
        'product_id' => $product->id,
        'product_name' => $product->name,
        'unit_price' => $product->price,
        'quantity' => 2,
    ]);

    $this->actingAs($staff)
        ->get(route('pos.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('pos/Index')
            ->where('sales.data.0.id', $sale->id)
            ->where('sales.data.0.customer_name', 'Juan Dela Cruz')
            ->where('sales.data.0.payment_method', PaymentMethod::GCash->value)
            ->where('sales.data.0.item_count', 2)
            ->where('sales.data.0.total', 91)
            ->where('sales.data.0.staff.full_name', 'Ana Reyes')
            ->where('sales.data.0.items.0.product_name', 'Iced tea')
            ->where('sales.data.0.items.0.unit_price', 45.5)
            ->where('sales.data.0.items.0.quantity', 2)
            ->where('sales.data.0.created_at', $sale->created_at?->toISOString())
            ->etc()
        );
});

test('admin_can_reverse_sale', function () {
    $admin = User::factory()->admin()->create();
    $sale = reversalSale(['total' => 250]);
    $item = $sale->items()->create([
        'product_id' => null,
        'product_name' => 'Snack',
        'unit_price' => 250,
        'quantity' => 1,
    ]);

    $this->actingAs($admin)
        ->delete(route('pos.sales.destroy', $sale))
        ->assertRedirect()
        ->assertSessionHas('sale.reversed');

    expect(PosSale::query()->find($sale->id))->toBeNull()
        ->and($sale->items()->count())->toBe(0)
        ->and($item->fresh())->toBeNull();
});

test('staff_cannot_reverse_sale', function () {
    $staff = User::factory()->staff()->create();
    $sale = reversalSale(['total' => 250]);

    $this->actingAs($staff)
        ->delete(route('pos.sales.destroy', $sale))
        ->assertForbidden();

    expect(PosSale::query()->find($sale->id))->not->toBeNull();
});

test('reversal_updates_dashboard_totals', function () {
    $admin = User::factory()->admin()->create();
    $kept = reversalSale(['total' => 300]);
    $reversed = reversalSale(['total' => 450]);

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('statistics.total_pos_sales', 750)
            ->etc()
        );

    $this->actingAs($admin)
        ->delete(route('pos.sales.destroy', $reversed))
        ->assertRedirect();

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('statistics.total_pos_sales', 300)
            ->etc()
        );

    expect(PosSale::query()->pluck('id')->all())->toBe([$kept->id]);
});
