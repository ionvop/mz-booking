import { router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import type { FormEvent } from 'react';

import EmptyState from '@/components/ui/EmptyState';
import Modal from '@/components/ui/Modal';
import { formatCurrency } from '@/lib/booking';
import {
    destroy as destroyProduct,
    store as storeProduct,
    toggleActive as toggleProductActive,
    update as updateProduct,
} from '@/routes/admin/products';
import type { Product } from '@/types';

type Props = {
    products: Product[];
};

type EditDraft = {
    name: string;
    category: string;
    price: string;
};

type EditErrors = Partial<Record<keyof EditDraft | 'active', string>>;

const inputClass =
    'mt-1 w-full rounded-md border border-line bg-card px-3 py-2 text-sm text-ink focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20';

function sortProducts(products: Product[]): Product[] {
    return [...products].sort(
        (a, b) =>
            a.category.localeCompare(b.category) ||
            a.name.localeCompare(b.name),
    );
}

export default function ProductManagement({ products }: Props) {
    const [editingId, setEditingId] = useState<number | null>(null);
    const [editDraft, setEditDraft] = useState<EditDraft>({
        name: '',
        category: '',
        price: '',
    });
    const [editErrors, setEditErrors] = useState<EditErrors>({});
    const [deletingProduct, setDeletingProduct] = useState<Product | null>(
        null,
    );
    const [processing, setProcessing] = useState(false);
    const [actionError, setActionError] = useState<string | null>(null);

    const form = useForm({
        name: '',
        category: '',
        price: '',
        active: true,
    });

    function submitCreate(event: FormEvent<HTMLFormElement>): void {
        event.preventDefault();

        form.post(storeProduct.url(), {
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    }

    function startEdit(product: Product): void {
        setActionError(null);
        setEditErrors({});
        setEditingId(product.id);
        setEditDraft({
            name: product.name,
            category: product.category,
            price: String(product.price),
        });
    }

    function cancelEdit(): void {
        setEditingId(null);
        setEditErrors({});
    }

    function saveEdit(product: Product): void {
        if (processing) {
            return;
        }

        setProcessing(true);
        setActionError(null);
        setEditErrors({});

        router.visit(updateProduct.url(product.id), {
            method: 'patch',
            data: {
                name: editDraft.name,
                category: editDraft.category,
                price: editDraft.price,
                active: product.active,
            },
            preserveScroll: true,
            onSuccess: () => {
                setEditingId(null);
                router.reload({ only: ['products'] });
            },
            onError: (errors) => {
                setEditErrors(errors as EditErrors);
                const message = errors.name ?? errors.category ?? errors.price;
                setActionError(
                    typeof message === 'string'
                        ? message
                        : 'The product could not be updated.',
                );
            },
            onFinish: () => setProcessing(false),
        });
    }

    function toggleActive(product: Product): void {
        if (processing) {
            return;
        }

        setProcessing(true);
        setActionError(null);

        router.patch(
            toggleProductActive.url(product.id),
            {},
            {
                preserveScroll: true,
                onSuccess: () => router.reload({ only: ['products'] }),
                onError: () =>
                    setActionError('The visibility could not be changed.'),
                onFinish: () => setProcessing(false),
            },
        );
    }

    function confirmDelete(): void {
        if (deletingProduct === null || processing) {
            return;
        }

        setProcessing(true);
        setActionError(null);

        router.delete(destroyProduct.url(deletingProduct.id), {
            preserveScroll: true,
            onSuccess: () => {
                setDeletingProduct(null);
                router.reload({ only: ['products'] });
            },
            onError: () => setActionError('The product could not be deleted.'),
            onFinish: () => setProcessing(false),
        });
    }

    const sorted = sortProducts(products);
    const categories = [...new Set(products.map((product) => product.category))]
        .filter((category) => category.trim() !== '')
        .sort((a, b) => a.localeCompare(b));

    return (
        <div className="space-y-6">
            <section className="rounded-card bg-card p-8 shadow-sm">
                <h2 className="font-display text-xl font-semibold text-ink">
                    Add product
                </h2>
                <p className="mt-2 text-sm text-muted">
                    New products are available for sale immediately.
                </p>

                <form
                    onSubmit={submitCreate}
                    className="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4"
                >
                    <div>
                        <label
                            htmlFor="product-name"
                            className="block text-sm font-medium text-ink"
                        >
                            Name
                        </label>
                        <input
                            id="product-name"
                            type="text"
                            maxLength={255}
                            value={form.data.name}
                            onChange={(event) =>
                                form.setData('name', event.target.value)
                            }
                            aria-invalid={form.errors.name ? true : undefined}
                            aria-describedby={
                                form.errors.name
                                    ? 'product-name-error'
                                    : undefined
                            }
                            className={inputClass}
                        />
                        {form.errors.name && (
                            <p
                                id="product-name-error"
                                role="alert"
                                className="mt-1 text-sm text-error"
                            >
                                {form.errors.name}
                            </p>
                        )}
                    </div>

                    <div>
                        <label
                            htmlFor="product-category"
                            className="block text-sm font-medium text-ink"
                        >
                            Category
                        </label>
                        <input
                            id="product-category"
                            type="text"
                            list="product-category-options"
                            maxLength={100}
                            value={form.data.category}
                            onChange={(event) =>
                                form.setData('category', event.target.value)
                            }
                            aria-invalid={
                                form.errors.category ? true : undefined
                            }
                            aria-describedby={
                                form.errors.category
                                    ? 'product-category-error'
                                    : undefined
                            }
                            className={inputClass}
                        />
                        <datalist id="product-category-options">
                            {categories.map((category) => (
                                <option key={category} value={category} />
                            ))}
                        </datalist>
                        {form.errors.category && (
                            <p
                                id="product-category-error"
                                role="alert"
                                className="mt-1 text-sm text-error"
                            >
                                {form.errors.category}
                            </p>
                        )}
                    </div>

                    <div>
                        <label
                            htmlFor="product-price"
                            className="block text-sm font-medium text-ink"
                        >
                            Price
                        </label>
                        <div className="relative mt-1">
                            <span
                                aria-hidden="true"
                                className="pointer-events-none absolute inset-y-0 left-3 flex items-center text-sm text-muted"
                            >
                                ₱
                            </span>
                            <input
                                id="product-price"
                                type="number"
                                min="0"
                                step="0.01"
                                value={form.data.price}
                                onChange={(event) =>
                                    form.setData('price', event.target.value)
                                }
                                aria-invalid={
                                    form.errors.price ? true : undefined
                                }
                                aria-describedby={
                                    form.errors.price
                                        ? 'product-price-error'
                                        : undefined
                                }
                                className={`${inputClass.replace('mt-1 ', '')} pl-8`}
                            />
                        </div>
                        {form.errors.price && (
                            <p
                                id="product-price-error"
                                role="alert"
                                className="mt-1 text-sm text-error"
                            >
                                {form.errors.price}
                            </p>
                        )}
                    </div>

                    <div className="flex items-end">
                        <button
                            type="submit"
                            disabled={form.processing}
                            className="w-full rounded-md bg-primary px-4 py-2 text-sm font-semibold text-card hover:bg-dark disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            {form.processing ? 'Adding…' : 'Add product'}
                        </button>
                    </div>
                </form>
            </section>

            <section className="space-y-4 rounded-card bg-card p-8 shadow-sm">
                <div>
                    <h2 className="font-display text-xl font-semibold text-ink">
                        Product catalogue
                    </h2>
                    <p className="mt-2 text-sm text-muted">
                        Edit prices, hide unavailable items, or remove products
                        from the catalogue.
                    </p>
                </div>

                {actionError && (
                    <p
                        role="alert"
                        className="rounded-md bg-error/10 px-4 py-3 text-sm text-error"
                    >
                        {actionError}
                    </p>
                )}

                {sorted.length === 0 ? (
                    <EmptyState
                        title="No products yet"
                        description="Add a product to start building the catalogue."
                    />
                ) : (
                    <div className="overflow-x-auto rounded-md border border-line">
                        <table className="w-full min-w-[620px] text-left text-sm text-ink">
                            <thead className="bg-page/60 text-xs font-semibold tracking-wide text-muted uppercase">
                                <tr>
                                    <th className="px-4 py-3">Name</th>
                                    <th className="px-4 py-3">Category</th>
                                    <th className="px-4 py-3">Price</th>
                                    <th className="px-4 py-3">Status</th>
                                    <th className="px-4 py-3 text-right">
                                        Actions
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {sorted.map((product) => {
                                    const isEditing = editingId === product.id;

                                    return (
                                        <tr
                                            key={product.id}
                                            className="border-t border-line"
                                        >
                                            <td className="px-4 py-3">
                                                {isEditing ? (
                                                    <>
                                                        <input
                                                            aria-label={`Name for ${product.name}`}
                                                            type="text"
                                                            maxLength={255}
                                                            value={
                                                                editDraft.name
                                                            }
                                                            onChange={(event) =>
                                                                setEditDraft({
                                                                    ...editDraft,
                                                                    name: event
                                                                        .target
                                                                        .value,
                                                                })
                                                            }
                                                            aria-invalid={
                                                                editErrors.name
                                                                    ? true
                                                                    : undefined
                                                            }
                                                            className={
                                                                inputClass
                                                            }
                                                        />
                                                        {editErrors.name && (
                                                            <p
                                                                role="alert"
                                                                className="mt-1 text-xs text-error"
                                                            >
                                                                {
                                                                    editErrors.name
                                                                }
                                                            </p>
                                                        )}
                                                    </>
                                                ) : (
                                                    <span className="font-semibold">
                                                        {product.name}
                                                    </span>
                                                )}
                                            </td>
                                            <td className="px-4 py-3">
                                                {isEditing ? (
                                                    <>
                                                        <input
                                                            aria-label={`Category for ${product.name}`}
                                                            type="text"
                                                            maxLength={100}
                                                            value={
                                                                editDraft.category
                                                            }
                                                            onChange={(event) =>
                                                                setEditDraft({
                                                                    ...editDraft,
                                                                    category:
                                                                        event
                                                                            .target
                                                                            .value,
                                                                })
                                                            }
                                                            aria-invalid={
                                                                editErrors.category
                                                                    ? true
                                                                    : undefined
                                                            }
                                                            className={
                                                                inputClass
                                                            }
                                                        />
                                                        {editErrors.category && (
                                                            <p
                                                                role="alert"
                                                                className="mt-1 text-xs text-error"
                                                            >
                                                                {
                                                                    editErrors.category
                                                                }
                                                            </p>
                                                        )}
                                                    </>
                                                ) : (
                                                    product.category
                                                )}
                                            </td>
                                            <td className="px-4 py-3">
                                                {isEditing ? (
                                                    <>
                                                        <div className="relative mt-1">
                                                            <span
                                                                aria-hidden="true"
                                                                className="pointer-events-none absolute inset-y-0 left-3 flex items-center text-sm text-muted"
                                                            >
                                                                ₱
                                                            </span>
                                                            <input
                                                                aria-label={`Price for ${product.name}`}
                                                                type="number"
                                                                min="0"
                                                                step="0.01"
                                                                value={
                                                                    editDraft.price
                                                                }
                                                                onChange={(
                                                                    event,
                                                                ) =>
                                                                    setEditDraft(
                                                                        {
                                                                            ...editDraft,
                                                                            price: event
                                                                                .target
                                                                                .value,
                                                                        },
                                                                    )
                                                                }
                                                                aria-invalid={
                                                                    editErrors.price
                                                                        ? true
                                                                        : undefined
                                                                }
                                                                className={`${inputClass.replace('mt-1 ', '')} pl-8`}
                                                            />
                                                        </div>
                                                        {editErrors.price && (
                                                            <p
                                                                role="alert"
                                                                className="mt-1 text-xs text-error"
                                                            >
                                                                {
                                                                    editErrors.price
                                                                }
                                                            </p>
                                                        )}
                                                    </>
                                                ) : (
                                                    <span className="font-semibold">
                                                        {formatCurrency(
                                                            product.price,
                                                        )}
                                                    </span>
                                                )}
                                            </td>
                                            <td className="px-4 py-3">
                                                <span
                                                    className={
                                                        product.active
                                                            ? 'rounded-full bg-primary/10 px-2 py-1 text-xs font-semibold text-primary'
                                                            : 'rounded-full bg-muted/10 px-2 py-1 text-xs font-semibold text-muted'
                                                    }
                                                >
                                                    {product.active
                                                        ? 'Available'
                                                        : 'Hidden'}
                                                </span>
                                            </td>
                                            <td className="px-4 py-3">
                                                <div className="flex flex-wrap justify-end gap-2">
                                                    {isEditing ? (
                                                        <>
                                                            <button
                                                                type="button"
                                                                disabled={
                                                                    processing
                                                                }
                                                                onClick={() =>
                                                                    saveEdit(
                                                                        product,
                                                                    )
                                                                }
                                                                className="rounded-md bg-primary px-3 py-1.5 text-xs font-semibold text-card hover:bg-dark disabled:opacity-60"
                                                            >
                                                                Save
                                                            </button>
                                                            <button
                                                                type="button"
                                                                onClick={
                                                                    cancelEdit
                                                                }
                                                                className="rounded-md border border-line px-3 py-1.5 text-xs font-semibold text-ink hover:bg-tint-1"
                                                            >
                                                                Cancel
                                                            </button>
                                                        </>
                                                    ) : (
                                                        <>
                                                            <button
                                                                type="button"
                                                                onClick={() =>
                                                                    startEdit(
                                                                        product,
                                                                    )
                                                                }
                                                                className="rounded-md border border-line px-3 py-1.5 text-xs font-semibold text-ink hover:bg-tint-1"
                                                            >
                                                                Edit
                                                            </button>
                                                            <button
                                                                type="button"
                                                                disabled={
                                                                    processing
                                                                }
                                                                onClick={() =>
                                                                    toggleActive(
                                                                        product,
                                                                    )
                                                                }
                                                                className="rounded-md border border-line px-3 py-1.5 text-xs font-semibold text-primary hover:bg-tint-1 disabled:opacity-60"
                                                            >
                                                                {product.active
                                                                    ? 'Hide'
                                                                    : 'Show'}
                                                            </button>
                                                            <button
                                                                type="button"
                                                                onClick={() => {
                                                                    setActionError(
                                                                        null,
                                                                    );
                                                                    setDeletingProduct(
                                                                        product,
                                                                    );
                                                                }}
                                                                className="rounded-md border border-error/30 px-3 py-1.5 text-xs font-semibold text-error hover:bg-error/5"
                                                            >
                                                                Delete
                                                            </button>
                                                        </>
                                                    )}
                                                </div>
                                            </td>
                                        </tr>
                                    );
                                })}
                            </tbody>
                        </table>
                    </div>
                )}
            </section>

            <Modal
                open={deletingProduct !== null}
                onClose={() => setDeletingProduct(null)}
                title="Delete product"
                description="This removes the product from the catalogue. Past sales keep their recorded details."
                footer={
                    <>
                        <button
                            type="button"
                            onClick={() => setDeletingProduct(null)}
                            disabled={processing}
                            className="rounded-md border border-line px-4 py-2 text-sm font-semibold text-ink hover:bg-tint-1 disabled:opacity-60"
                        >
                            Cancel
                        </button>
                        <button
                            type="button"
                            onClick={confirmDelete}
                            disabled={processing}
                            className="rounded-md bg-error px-4 py-2 text-sm font-semibold text-white hover:bg-error/90 disabled:opacity-60"
                        >
                            {processing ? 'Deleting…' : 'Delete product'}
                        </button>
                    </>
                }
            >
                <p className="text-sm text-ink">
                    Delete <strong>{deletingProduct?.name}</strong>? This cannot
                    be undone.
                </p>
            </Modal>
        </div>
    );
}
