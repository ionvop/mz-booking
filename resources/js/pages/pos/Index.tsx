import { Head, router, setLayoutProps, usePage } from '@inertiajs/react';
import { useState } from 'react';

import AppShell from '@/components/AppShell';
import Cart, { type CartItem } from '@/components/pos/Cart';
import ProductGrid from '@/components/pos/ProductGrid';
import ProductManagement from '@/components/pos/ProductManagement';
import { formatCurrency } from '@/lib/booking';
import type { PaymentMethod, PosSale, Product } from '@/types';

type Props = {
    products: Product[];
    sales: PosSale[];
};

const PAYMENT_METHODS: PaymentMethod[] = ['Cash', 'GCash', 'Card'];

export default function PosIndex({ products, sales }: Props) {
    const isAdmin = usePage().props.auth.user?.role === 'admin';
    const [cart, setCart] = useState<CartItem[]>([]);
    const [confirmation, setConfirmation] = useState<string | null>(null);
    setLayoutProps({ title: 'Point of Sale' });

    function addToCart(product: Product): void {
        setConfirmation(null);
        setCart((current) => {
            const existing = current.find(
                (item) => item.product.id === product.id,
            );

            if (existing) {
                return current.map((item) =>
                    item.product.id === product.id
                        ? { ...item, quantity: item.quantity + 1 }
                        : item,
                );
            }

            return [...current, { product, quantity: 1 }];
        });
    }

    function changeQuantity(productId: number, quantity: number): void {
        setCart((current) =>
            current.map((item) =>
                item.product.id === productId ? { ...item, quantity } : item,
            ),
        );
    }

    function removeFromCart(productId: number): void {
        setCart((current) =>
            current.filter((item) => item.product.id !== productId),
        );
    }

    function completeSale(total: number): void {
        setCart([]);
        setConfirmation(`Sale recorded for ${formatCurrency(total)}.`);
        router.reload({ only: ['sales'] });
    }

    return (
        <>
            <Head title="Point of Sale" />
            <div className="space-y-6">
                <div className="rounded-card bg-card p-8 shadow-sm">
                    <h1 className="font-display text-2xl font-semibold text-ink">
                        Point of Sale
                    </h1>
                    <p className="mt-2 text-sm text-muted">
                        Record in-club sales and manage the product catalogue.
                    </p>
                </div>

                {confirmation && (
                    <div
                        role="status"
                        className="rounded-md border border-primary bg-primary/10 px-4 py-3 text-sm font-semibold text-primary"
                    >
                        {confirmation}
                    </div>
                )}

                <div className="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_320px]">
                    <ProductGrid products={products} onAdd={addToCart} />
                    <Cart
                        items={cart}
                        paymentMethods={PAYMENT_METHODS}
                        onQuantityChange={changeQuantity}
                        onRemove={removeFromCart}
                        onCompleted={completeSale}
                    />
                </div>

                <section className="rounded-card border border-line bg-card p-5 shadow-sm">
                    <p className="text-[10px] font-semibold tracking-widest text-primary uppercase">
                        Transactions
                    </p>
                    <h2 className="font-display text-xl font-semibold text-ink">
                        Recent sales
                    </h2>
                    {sales.length === 0 ? (
                        <p className="mt-4 text-sm text-muted">
                            No sales recorded yet.
                        </p>
                    ) : (
                        <ul className="mt-4 divide-y divide-line">
                            {sales.map((sale) => (
                                <li
                                    key={sale.id}
                                    className="flex flex-wrap items-center justify-between gap-2 py-3 text-sm"
                                >
                                    <div>
                                        <p className="font-semibold text-ink">
                                            #{sale.id} ·{' '}
                                            {sale.customer_name ?? 'Walk-in'}
                                        </p>
                                        <p className="text-xs text-muted">
                                            {sale.payment_method} ·{' '}
                                            {sale.items.reduce(
                                                (count, item) =>
                                                    count + item.quantity,
                                                0,
                                            )}{' '}
                                            items
                                        </p>
                                    </div>
                                    <span className="font-semibold text-ink">
                                        {formatCurrency(sale.total)}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    )}
                </section>

                {isAdmin && <ProductManagement products={products} />}
            </div>
        </>
    );
}

PosIndex.layout = (page: React.ReactNode) => <AppShell>{page}</AppShell>;
