import { Head, router, setLayoutProps, usePage } from '@inertiajs/react';
import { useState } from 'react';

import AppShell from '@/components/AppShell';
import Cart, { type CartItem } from '@/components/pos/Cart';
import ProductGrid from '@/components/pos/ProductGrid';
import ProductManagement from '@/components/pos/ProductManagement';
import SalesHistory from '@/components/pos/SalesHistory';
import { formatCurrency } from '@/lib/booking';
import type { Paginated, PaymentMethod, PosSale, Product } from '@/types';

type Props = {
    products: Product[];
    sales: Paginated<PosSale>;
    sales_total: number;
    date: string | null;
};

const PAYMENT_METHODS: PaymentMethod[] = ['Cash', 'GCash', 'Card'];

export default function PosIndex({
    products,
    sales,
    sales_total,
    date,
}: Props) {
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
        router.reload({ only: ['sales', 'sales_total'] });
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

                <SalesHistory
                    sales={sales}
                    salesTotal={sales_total}
                    date={date}
                    isAdmin={isAdmin}
                />

                {isAdmin && <ProductManagement products={products} />}
            </div>
        </>
    );
}

PosIndex.layout = (page: React.ReactNode) => <AppShell>{page}</AppShell>;
