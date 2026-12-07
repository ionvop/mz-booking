import { Form } from '@inertiajs/react';

import QuantityStepper from '@/components/ui/QuantityStepper';
import { store as storeSale } from '@/actions/App/Http/Controllers/PosController';
import { formatCurrency } from '@/lib/booking';
import type { PaymentMethod, Product } from '@/types';

export type CartItem = {
    product: Product;
    quantity: number;
};

type CartProps = {
    items: CartItem[];
    paymentMethods: PaymentMethod[];
    onQuantityChange: (productId: number, quantity: number) => void;
    onRemove: (productId: number) => void;
    onCompleted: (total: number) => void;
};

const inputClass =
    'mt-1 w-full rounded-md border border-line bg-card px-3 py-2 text-sm text-ink focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20';

export default function Cart({
    items,
    paymentMethods,
    onQuantityChange,
    onRemove,
    onCompleted,
}: CartProps) {
    const total = items.reduce(
        (sum, item) => sum + item.product.price * item.quantity,
        0,
    );

    return (
        <section className="rounded-card border border-line bg-card p-5 shadow-sm">
            <p className="text-[10px] font-semibold tracking-widest text-primary uppercase">
                Checkout
            </p>
            <h2 className="font-display text-xl font-semibold text-ink">
                Cart
            </h2>

            <Form
                {...storeSale.form()}
                resetOnSuccess
                onSubmitComplete={() => {
                    onCompleted(total);
                }}
                className="mt-4 space-y-5"
            >
                {({ errors, processing }) => (
                    <>
                        {items.length === 0 ? (
                            <p className="rounded-md border border-dashed border-line px-4 py-6 text-center text-sm text-muted">
                                Select products to start a sale.
                            </p>
                        ) : (
                            <ul className="space-y-3">
                                {items.map((item, index) => (
                                    <li
                                        key={item.product.id}
                                        className="flex items-center justify-between gap-3 border-b border-line pb-3 last:border-0 last:pb-0"
                                    >
                                        <div className="min-w-0 flex-1">
                                            <p className="truncate text-sm font-semibold text-ink">
                                                {item.product.name}
                                            </p>
                                            <p className="text-xs text-muted">
                                                {formatCurrency(
                                                    item.product.price,
                                                )}{' '}
                                                each ·{' '}
                                                {formatCurrency(
                                                    item.product.price *
                                                        item.quantity,
                                                )}
                                            </p>
                                            <input
                                                type="hidden"
                                                name={`items[${index}][product_id]`}
                                                value={item.product.id}
                                            />
                                            <input
                                                type="hidden"
                                                name={`items[${index}][quantity]`}
                                                value={item.quantity}
                                            />
                                        </div>
                                        <QuantityStepper
                                            value={item.quantity}
                                            onChange={(quantity) =>
                                                onQuantityChange(
                                                    item.product.id,
                                                    quantity,
                                                )
                                            }
                                            label={item.product.name}
                                            min={1}
                                        />
                                        <button
                                            type="button"
                                            onClick={() =>
                                                onRemove(item.product.id)
                                            }
                                            aria-label={`Remove ${item.product.name}`}
                                            className="rounded-md px-2 py-1 text-sm text-muted hover:bg-error/10 hover:text-error"
                                        >
                                            ×
                                        </button>
                                    </li>
                                ))}
                            </ul>
                        )}

                        {errors.items && (
                            <p role="alert" className="text-sm text-error">
                                {errors.items}
                            </p>
                        )}

                        <div>
                            <label
                                htmlFor="sale-customer-name"
                                className="text-sm font-semibold text-ink"
                            >
                                Customer name (optional)
                            </label>
                            <input
                                id="sale-customer-name"
                                type="text"
                                name="customer_name"
                                maxLength={255}
                                aria-invalid={
                                    errors.customer_name ? true : undefined
                                }
                                aria-describedby={
                                    errors.customer_name
                                        ? 'sale-customer-name-error'
                                        : undefined
                                }
                                className={inputClass}
                                placeholder="Walk-in customer"
                            />
                            {errors.customer_name && (
                                <p
                                    id="sale-customer-name-error"
                                    role="alert"
                                    className="mt-1 text-sm text-error"
                                >
                                    {errors.customer_name}
                                </p>
                            )}
                        </div>

                        <div>
                            <label
                                htmlFor="sale-payment-method"
                                className="text-sm font-semibold text-ink"
                            >
                                Payment method
                            </label>
                            <select
                                id="sale-payment-method"
                                name="payment_method"
                                defaultValue={paymentMethods[0] ?? 'Cash'}
                                aria-invalid={
                                    errors.payment_method ? true : undefined
                                }
                                aria-describedby={
                                    errors.payment_method
                                        ? 'sale-payment-method-error'
                                        : undefined
                                }
                                className={inputClass}
                            >
                                {paymentMethods.map((method) => (
                                    <option key={method} value={method}>
                                        {method}
                                    </option>
                                ))}
                            </select>
                            {errors.payment_method && (
                                <p
                                    id="sale-payment-method-error"
                                    role="alert"
                                    className="mt-1 text-sm text-error"
                                >
                                    {errors.payment_method}
                                </p>
                            )}
                        </div>

                        <div className="flex items-center justify-between border-t border-line pt-4">
                            <span className="text-sm font-semibold text-muted">
                                Total
                            </span>
                            <span className="font-display text-2xl font-semibold text-ink">
                                {formatCurrency(total)}
                            </span>
                        </div>

                        <button
                            type="submit"
                            disabled={processing || items.length === 0}
                            className="w-full rounded-md bg-primary px-4 py-2 text-sm font-semibold text-card hover:bg-dark disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            {processing ? 'Recording…' : 'Record sale'}
                        </button>
                    </>
                )}
            </Form>
        </section>
    );
}
