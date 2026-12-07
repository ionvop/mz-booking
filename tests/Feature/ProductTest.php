<?php

use App\Models\Product;
use App\Models\User;

test('admin_can_create_product', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.products.store'), [
            'name' => 'Sports towel',
            'category' => 'Accessories',
            'price' => 150,
            'active' => true,
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('products', [
        'name' => 'Sports towel',
        'category' => 'Accessories',
        'price' => 150,
        'active' => true,
    ]);
});

test('admin_can_edit_product', function () {
    $admin = User::factory()->admin()->create();
    $product = Product::factory()->create([
        'name' => 'Old name',
        'category' => 'Drinks',
        'price' => 50,
    ]);

    $this->actingAs($admin)
        ->patch(route('admin.products.update', $product), [
            'name' => 'New name',
            'category' => 'Equipment',
            'price' => 75.5,
            'active' => true,
        ])
        ->assertRedirect();

    $product->refresh();

    expect($product->name)->toBe('New name')
        ->and($product->category)->toBe('Equipment')
        ->and((float) $product->price)->toBe(75.5)
        ->and($product->active)->toBeTrue();
});

test('admin_can_hide_and_show_product', function () {
    $admin = User::factory()->admin()->create();
    $product = Product::factory()->create(['active' => true]);

    $this->actingAs($admin)
        ->patch(route('admin.products.toggle-active', $product))
        ->assertRedirect();

    $product->refresh();

    expect($product->active)->toBeFalse()
        ->and(Product::whereKey($product->id)->exists())->toBeTrue();

    $this->actingAs($admin)
        ->patch(route('admin.products.toggle-active', $product))
        ->assertRedirect();

    expect($product->refresh()->active)->toBeTrue();
});

test('admin_can_delete_product', function () {
    $admin = User::factory()->admin()->create();
    $product = Product::factory()->create();

    $this->actingAs($admin)
        ->delete(route('admin.products.destroy', $product))
        ->assertRedirect();

    $this->assertDatabaseMissing('products', ['id' => $product->id]);
});

test('product_requires_non_negative_price', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.products.store'), [
            'name' => 'Invalid product',
            'category' => 'Drinks',
            'price' => -1,
        ])
        ->assertSessionHasErrors('price');

    $this->actingAs($admin)
        ->post(route('admin.products.store'), [
            'name' => '',
            'category' => '',
            'price' => 10,
        ])
        ->assertSessionHasErrors(['name', 'category']);

    expect(Product::where('name', 'Invalid product')->exists())->toBeFalse();
});

test('staff_cannot_manage_products', function () {
    $staff = User::factory()->staff()->create();
    $product = Product::factory()->create();

    $this->actingAs($staff)
        ->get(route('pos.index'))
        ->assertOk();

    $this->actingAs($staff)
        ->post(route('admin.products.store'), [
            'name' => 'Unauthorised product',
            'category' => 'Drinks',
            'price' => 10,
        ])
        ->assertForbidden();

    $this->actingAs($staff)
        ->patch(route('admin.products.update', $product), [
            'name' => 'Unauthorised edit',
            'category' => 'Drinks',
            'price' => 10,
        ])
        ->assertForbidden();

    $this->actingAs($staff)
        ->patch(route('admin.products.toggle-active', $product))
        ->assertForbidden();

    $this->actingAs($staff)
        ->delete(route('admin.products.destroy', $product))
        ->assertForbidden();

    expect(Product::whereKey($product->id)->firstOrFail()->name)
        ->toBe($product->name)
        ->and(Product::where('name', 'Unauthorised product')->exists())->toBeFalse();
});
