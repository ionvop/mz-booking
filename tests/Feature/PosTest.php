<?php

use App\Models\PosSale;
use App\Models\PosSaleItem;
use App\Models\Product;

test('product_factory_creates_active_product', function () {
    $product = Product::factory()->create();

    expect($product->active)->toBeTrue()
        ->and($product->name)->not->toBeEmpty()
        ->and($product->price)->toBeString()
        ->and(Product::whereKey($product->id)->exists())->toBeTrue();
});

test('pos_sale_factory_creates_items_with_snapshots', function () {
    $sale = PosSale::factory()->create();

    $items = $sale->items;

    expect($items)->not->toBeEmpty()
        ->and($items->count())->toBeLessThanOrEqual(3)
        ->and($items->every(fn (PosSaleItem $item): bool => $item->product_name === $item->product?->name))->toBeTrue()
        ->and($items->every(fn (PosSaleItem $item): bool => $item->unit_price === $item->product?->price))->toBeTrue()
        ->and($items->every(fn (PosSaleItem $item): bool => $item->quantity >= 1))->toBeTrue()
        ->and(PosSaleItem::where('sale_id', $sale->id)->count())->toBe($items->count())
        ->and((float) $sale->total)->toBeFloat()
        ->and(round((float) $sale->total, 2))->toBe(round($items->sum(fn (PosSaleItem $item): float => (float) $item->unit_price * $item->quantity), 2));
});

test('deleting_product_preserves_sale_item_snapshots', function () {
    $sale = PosSale::factory()->create();
    $item = $sale->items->first();

    $productId = $item->product_id;
    $productName = $item->product_name;
    $unitPrice = $item->unit_price;

    Product::whereKey($productId)->delete();

    $item->refresh();

    expect(PosSaleItem::whereKey($item->id)->exists())->toBeTrue()
        ->and($item->product_id)->toBeNull()
        ->and($item->product_name)->toBe($productName)
        ->and($item->unit_price)->toBe($unitPrice)
        ->and(PosSale::whereKey($sale->id)->exists())->toBeTrue();
});

test('deleting_sale_removes_its_items', function () {
    $sale = PosSale::factory()->create();

    $itemIds = $sale->items->modelKeys();

    expect($itemIds)->not->toBeEmpty();

    $sale->delete();

    expect(PosSaleItem::whereIn('id', $itemIds)->exists())->toBeFalse();
});
