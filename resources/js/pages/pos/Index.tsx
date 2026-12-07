import { Head, setLayoutProps, usePage } from '@inertiajs/react';

import AppShell from '@/components/AppShell';
import ProductManagement from '@/components/pos/ProductManagement';
import type { Product } from '@/types';

type Props = {
    products: Product[];
};

export default function PosIndex({ products }: Props) {
    const isAdmin = usePage().props.auth.user?.role === 'admin';
    setLayoutProps({ title: 'Point of Sale' });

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

                {isAdmin && <ProductManagement products={products} />}
            </div>
        </>
    );
}

PosIndex.layout = (page: React.ReactNode) => <AppShell>{page}</AppShell>;
