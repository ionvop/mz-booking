<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AuditAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProductRequest;
use App\Http\Requests\Admin\UpdateProductRequest;
use App\Models\Product;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ProductController extends Controller
{
    public function __construct(public AuditService $audit) {}

    /**
     * Add a product to the catalogue.
     */
    public function store(StoreProductRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        Gate::forUser($user)->authorize('manage', Product::class);

        $product = Product::create($request->validated());

        $this->audit->record(
            AuditAction::ProductCreated,
            $user,
            $product,
            after: $this->productSnapshot($product),
        );

        return back()->with('product.created', 'The product has been added.');
    }

    /**
     * Edit an existing catalogue product.
     */
    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        Gate::forUser($user)->authorize('manage', Product::class);

        $before = $this->productSnapshot($product);
        $product->update($request->validated());

        $this->audit->record(
            AuditAction::ProductUpdated,
            $user,
            $product,
            before: $before,
            after: $this->productSnapshot($product),
        );

        return back()->with('product.updated', 'The product has been updated.');
    }

    /**
     * Remove a product from the catalogue.
     *
     * Historical sale items keep their snapshots via nullOnDelete.
     */
    public function destroy(Request $request, Product $product): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        Gate::forUser($user)->authorize('manage', Product::class);

        $before = $this->productSnapshot($product);
        $product->delete();

        $this->audit->record(
            AuditAction::ProductDeleted,
            $user,
            $product,
            before: $before,
        );

        return back()->with('product.deleted', 'The product has been deleted.');
    }

    /**
     * Toggle whether a product is available for sale (FR-18).
     */
    public function toggleActive(Request $request, Product $product): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        Gate::forUser($user)->authorize('manage', Product::class);

        $before = $this->productSnapshot($product);
        $product->update(['active' => ! $product->active]);

        $this->audit->record(
            AuditAction::ProductToggled,
            $user,
            $product,
            before: $before,
            after: $this->productSnapshot($product),
        );

        return back()->with('product.visibility_updated', 'The product visibility has been updated.');
    }

    /**
     * Build a compact snapshot of a product for the audit trail.
     *
     * @return array<string, mixed>
     */
    private function productSnapshot(Product $product): array
    {
        return [
            'name' => $product->name,
            'category' => $product->category,
            'price' => (float) $product->price,
            'active' => $product->active,
        ];
    }
}
