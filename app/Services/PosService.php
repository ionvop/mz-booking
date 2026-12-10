<?php

namespace App\Services;

use App\Enums\AuditAction;
use App\Enums\PaymentMethod;
use App\Models\PosSale;
use App\Models\PosSaleItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PosService
{
    public function __construct(public AuditService $audit) {}

    /**
     * Record a sale using current catalogue prices (BR-08).
     *
     * The transaction re-checks that every product is active and loads its
     * price inside the same unit of work, so client-supplied prices can never
     * influence the total. Names and prices are snapshotted onto each item.
     *
     * @param  array<string, mixed>  $validated
     */
    public function createSale(User $user, array $validated): PosSale
    {
        /** @var list<array{product_id: int, quantity: int}> $items */
        $items = $validated['items'];

        return DB::transaction(function () use ($user, $validated, $items): PosSale {
            $products = Product::query()
                ->where('active', true)
                ->whereIn('id', array_column($items, 'product_id'))
                ->get()
                ->keyBy('id');

            $lines = [];

            foreach ($items as $index => $item) {
                $product = $products->get($item['product_id']);

                if (! $product instanceof Product) {
                    throw ValidationException::withMessages([
                        "items.{$index}.product_id" => 'The selected product is unavailable.',
                    ]);
                }

                $lines[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'unit_price' => (float) $product->price,
                    'quantity' => $item['quantity'],
                ];
            }

            $total = 0.0;

            foreach ($lines as $line) {
                $total += $line['unit_price'] * $line['quantity'];
            }

            $sale = PosSale::query()->create([
                'staff_user_id' => $user->id,
                'customer_name' => $validated['customer_name'] ?? null,
                'payment_method' => PaymentMethod::from((string) $validated['payment_method']),
                'total' => $total,
            ]);

            $sale->items()->createMany($lines);

            $this->audit->record(
                AuditAction::SaleRecorded,
                $user,
                $sale,
                after: $this->saleSnapshot($sale),
            );

            return $sale;
        });
    }

    /**
     * Build a compact snapshot of a sale for the audit trail.
     *
     * @return array<string, mixed>
     */
    private function saleSnapshot(PosSale $sale): array
    {
        return [
            'customer_name' => $sale->customer_name,
            'payment_method' => $sale->payment_method->value,
            'total' => (float) $sale->total,
            'items' => $sale->items()->get()->map(fn (PosSaleItem $item): array => [
                'product_name' => $item->product_name,
                'unit_price' => (float) $item->unit_price,
                'quantity' => $item->quantity,
            ])->all(),
        ];
    }
}
