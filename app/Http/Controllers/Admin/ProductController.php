<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProductRequest;
use App\Http\Requests\Admin\UpdateProductRequest;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ProductController extends Controller
{
    /**
     * Add a product to the catalogue.
     */
    public function store(StoreProductRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        Gate::forUser($user)->authorize('manage', Product::class);

        Product::create($request->validated());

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

        $product->update($request->validated());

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

        $product->delete();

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

        $product->update(['active' => ! $product->active]);

        return back()->with('product.visibility_updated', 'The product visibility has been updated.');
    }
}
