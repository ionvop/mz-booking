<?php

namespace App\Http\Controllers;

use App\Enums\AuditAction;
use App\Http\Requests\Pos\StoreSaleRequest;
use App\Models\PosSale;
use App\Models\PosSaleItem;
use App\Models\Product;
use App\Models\User;
use App\Services\AuditService;
use App\Services\PosService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class PosController extends Controller
{
    private const PER_PAGE = 10;

    public function __construct(public PosService $sales, public AuditService $audit) {}

    /**
     * Show the point-of-sale page with the catalogue and dated sales history (FR-18, FR-19, FR-20).
     *
     * The page is staff-facing; management mutations remain admin-only via
     * ProductPolicy::manage. Hidden products stay in the catalogue so admins
     * can restore them, but the sale grid only offers active products.
     */
    public function index(Request $request): Response
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'timezone' => ['nullable', 'timezone'],
        ]);

        /** @var string|null $date */
        $date = $validated['date'] ?? null;
        /** @var string $timezone */
        $timezone = $validated['timezone'] ?? 'UTC';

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

        $salesQuery = PosSale::query()
            ->with(['items', 'staff'])
            ->latest();

        if ($date !== null) {
            $localStart = CarbonImmutable::parse($date, $timezone)->startOfDay();
            $localEnd = $localStart->addDay();

            $salesQuery
                ->where('created_at', '>=', $localStart->utc())
                ->where('created_at', '<', $localEnd->utc());
        }

        $salesTotal = (float) (clone $salesQuery)->sum('total');

        $sales = $salesQuery
            ->paginate(self::PER_PAGE, ['*'], 'sales_page')
            ->withQueryString()
            ->through(fn (PosSale $sale): array => [
                'id' => $sale->id,
                'customer_name' => $sale->customer_name,
                'payment_method' => $sale->payment_method->value,
                'total' => (float) $sale->total,
                'created_at' => $sale->created_at?->toISOString(),
                'item_count' => $sale->items->sum('quantity'),
                'staff' => $sale->staff ? ['full_name' => $sale->staff->full_name] : null,
                'items' => $sale->items->map(fn (PosSaleItem $item): array => [
                    'product_name' => $item->product_name,
                    'unit_price' => (float) $item->unit_price,
                    'quantity' => $item->quantity,
                ])->all(),
            ]);

        return Inertia::render('pos/Index', [
            'products' => $products,
            'sales' => $sales,
            'sales_total' => $salesTotal,
            'date' => $date,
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

        $this->audit->record(
            AuditAction::SaleRecorded,
            $user,
            $sale,
            after: $this->saleSnapshot($sale),
        );

        return back()->with('sale.created', 'The sale has been recorded.')
            ->with('sale.total', (float) $sale->total);
    }

    /**
     * Reverse a sale by deleting it and its line items (FR-20, BR-15).
     *
     * Reversal is a hard delete, so dashboard aggregates over pos_sales
     * immediately stop counting the reversed sale.
     */
    public function destroy(Request $request, PosSale $sale): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        Gate::forUser($user)->authorize('reverse', $sale);

        DB::transaction(function () use ($sale, $user): void {
            $before = $this->saleSnapshot($sale);

            $sale->items()->delete();
            $sale->delete();

            $this->audit->record(
                AuditAction::SaleReversed,
                $user,
                $sale,
                before: $before,
            );
        });

        return back()->with('sale.reversed', 'The sale has been reversed.');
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
