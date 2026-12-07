<?php

namespace App\Http\Controllers;

use App\Http\Requests\Pos\StoreSaleRequest;
use App\Models\PosSale;
use App\Models\PosSaleItem;
use App\Models\Product;
use App\Models\User;
use App\Services\PosService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class PosController extends Controller
{
    public function __construct(public PosService $sales) {}

    /**
     * Show the point-of-sale page with the catalogue and recent sales (FR-18, FR-19).
     *
     * The page is staff-facing; management mutations remain admin-only via
     * ProductPolicy::manage. Hidden products stay in the catalogue so admins
     * can restore them, but the sale grid only offers active products.
     */
    public function index(): Response
    {
        $products = Product::query()
            ->orderBy('category')
            ->orderBy('name')
            ->get()
            ->map(fn (Product $product): array => [
                'id' => $product->id,
                'name' => $product->name,
                'category' => $product->category,
                'price' => (float) $product->price,
                'active' => $product->active,
            ])
            ->all();

        $sales = PosSale::query()
            ->with('items')
            ->latest()
            ->limit(10)
            ->get()
            ->map(fn (PosSale $sale): array => [
                'id' => $sale->id,
                'customer_name' => $sale->customer_name,
                'payment_method' => $sale->payment_method->value,
                'total' => (float) $sale->total,
                'created_at' => $sale->created_at?->toISOString(),
                'items' => $sale->items->map(fn (PosSaleItem $item): array => [
                    'product_name' => $item->product_name,
                    'unit_price' => (float) $item->unit_price,
                    'quantity' => $item->quantity,
                ])->all(),
            ])
            ->all();

        return Inertia::render('pos/Index', [
            'products' => $products,
            'sales' => $sales,
        ]);
    }

    /**
     * Record an in-club sale with a server-computed total (FR-19, BR-08).
     */
    public function store(StoreSaleRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        Gate::forUser($user)->authorize('create', PosSale::class);

        $sale = $this->sales->createSale($user, $request->validated());

        return back()->with('sale.created', 'The sale has been recorded.')
            ->with('sale.total', (float) $sale->total);
    }
}
