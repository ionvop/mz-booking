import EmptyState from '@/components/ui/EmptyState';
import { formatCurrency } from '@/lib/booking';
import type { Product } from '@/types';

type ProductGridProps = {
    products: Product[];
    onAdd: (product: Product) => void;
};

export default function ProductGrid({ products, onAdd }: ProductGridProps) {
    const activeProducts = products.filter((product) => product.active);

    return (
        <section className="rounded-card border border-line bg-card p-5 shadow-sm">
            <div className="mb-4 flex items-baseline justify-between gap-4">
                <div>
                    <p className="text-[10px] font-semibold tracking-widest text-primary uppercase">
                        Catalogue
                    </p>
                    <h2 className="font-display text-xl font-semibold text-ink">
                        Products
                    </h2>
                </div>
                <p className="text-sm text-muted">
                    {activeProducts.length} available
                </p>
            </div>

            {activeProducts.length === 0 ? (
                <EmptyState
                    title="No active products"
                    description="Ask an administrator to add products to the catalogue."
                />
            ) : (
                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    {activeProducts.map((product) => (
                        <button
                            key={product.id}
                            type="button"
                            onClick={() => onAdd(product)}
                            aria-label={`Add ${product.name} to cart`}
                            className="flex flex-col items-start gap-2 rounded-card border border-line bg-card p-4 text-left shadow-sm transition hover:border-primary hover:bg-tint-1 focus:ring-2 focus:ring-primary/30 focus:outline-none"
                        >
                            <span className="text-[10px] font-semibold tracking-widest text-muted uppercase">
                                {product.category}
                            </span>
                            <span className="font-display text-base font-semibold text-ink">
                                {product.name}
                            </span>
                            <span className="mt-auto text-sm font-semibold text-primary">
                                {formatCurrency(product.price)}
                            </span>
                        </button>
                    ))}
                </div>
            )}
        </section>
    );
}
