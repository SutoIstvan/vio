import { Link, useForm } from '@inertiajs/react';
import { AlertCircle, ArrowLeft } from 'lucide-react';
import { useId, useState } from 'react';
import type { FormEvent, InputHTMLAttributes, ReactNode } from 'react';
import {
    CartTotals,
    MinOrderProgress,
} from '@/components/storefront/cart/cart-summary';
import { useCart } from '@/components/storefront/cart-context';
import { Footer } from '@/components/storefront/footer';
import { Header } from '@/components/storefront/header';
import { ProductImage } from '@/components/storefront/picture';
import { useLocalizedRoute } from '@/hooks/use-localized-route';
import { useTrans } from '@/hooks/use-trans';
import { formatMoney, formatPhone } from '@/lib/format';
import { cn } from '@/lib/utils';
import { cart as cartPage } from '@/routes';
import checkoutRoutes from '@/routes/checkout';
import type { DeliveryMethod, PaymentMethod } from '@/types';

type CheckoutPageProps = {
    deliveryMethods: DeliveryMethod[];
    paymentMethods: PaymentMethod[];
    /** Addresses of the legal pages; null while a page doesn't exist. */
    legal: { offer: string | null; privacy: string | null };
    prefill: { email: string | null };
};

type CheckoutForm = {
    phone: string;
    first_name: string;
    last_name: string;
    middle_name: string;
    email: string;
    delivery_method: DeliveryMethod;
    city: string;
    warehouse: string;
    street: string;
    house: string;
    flat: string;
    payment_method: PaymentMethod;
    comment: string;
    do_not_call: boolean;
    idempotency_key: string;
    /** Honeypot: stays empty for people. */
    website: string;
};

/** One-page checkout (noindex); the summary is the shared `cart` prop. */
export default function CheckoutPage({
    deliveryMethods,
    paymentMethods,
    legal,
    prefill,
}: CheckoutPageProps) {
    const { t } = useTrans();
    const { cart } = useCart();
    const localized = useLocalizedRoute();
    // One key per visit to the page: repeated submits place one order.
    const [idempotencyKey] = useState(() => crypto.randomUUID());

    const form = useForm<CheckoutForm>({
        phone: '',
        first_name: '',
        last_name: '',
        middle_name: '',
        email: prefill.email ?? '',
        delivery_method: deliveryMethods[0],
        city: '',
        warehouse: '',
        street: '',
        house: '',
        flat: '',
        payment_method: paymentMethods[0],
        comment: '',
        do_not_call: false,
        idempotency_key: idempotencyKey,
        website: '',
    });
    const { data, setData, errors, processing } = form;
    const isCourier = data.delivery_method === 'np_courier';
    // Not a field: the cart itself could not be ordered (PlaceOrder).
    const cartError = (errors as Partial<Record<string, string>>).cart;

    const submit = (event: FormEvent) => {
        event.preventDefault();
        // The total the buyer sees on the button: refused if it changed meanwhile.
        form.transform((fields) => ({ ...fields, total: cart.total }));
        form.post(localized(checkoutRoutes.store().url), {
            preserveScroll: true,
            onError: () =>
                requestAnimationFrame(() =>
                    document
                        .querySelector<HTMLElement>(
                            '[aria-invalid="true"], [data-checkout-error]',
                        )
                        ?.focus(),
                ),
        });
    };

    return (
        <>
            <Header />

            <main className="pt-28 pb-24">
                <div className="mx-auto max-w-7xl px-6 lg:px-8">
                    <Link
                        href={localized(cartPage())}
                        className="vio-transition mt-8 inline-flex items-center gap-2 text-sm text-muted-foreground hover:text-foreground"
                    >
                        <ArrowLeft className="h-4 w-4" />
                        {t('storefront.checkout.back_to_cart')}
                    </Link>
                    <h1 className="mt-4 mb-10 font-serif text-4xl text-foreground md:text-5xl">
                        {t('storefront.checkout.title')}
                    </h1>

                    <div className="grid gap-10 lg:grid-cols-[1fr_420px] lg:items-start">
                        <form
                            onSubmit={submit}
                            noValidate
                            className="order-2 space-y-6 lg:order-1"
                        >
                            <Section title={t('storefront.checkout.contacts')}>
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <Field
                                        label={t(
                                            'storefront.checkout.fields.phone',
                                        )}
                                        error={errors.phone}
                                        className="sm:col-span-2"
                                        type="tel"
                                        inputMode="tel"
                                        autoComplete="tel"
                                        placeholder="+38 (0__) ___-__-__"
                                        value={data.phone}
                                        onChange={(value) =>
                                            setData('phone', value)
                                        }
                                        onBlur={() =>
                                            setData(
                                                'phone',
                                                formatPhone(data.phone.trim()),
                                            )
                                        }
                                    />
                                    <Field
                                        label={t(
                                            'storefront.checkout.fields.last_name',
                                        )}
                                        error={errors.last_name}
                                        autoComplete="family-name"
                                        value={data.last_name}
                                        onChange={(value) =>
                                            setData('last_name', value)
                                        }
                                    />
                                    <Field
                                        label={t(
                                            'storefront.checkout.fields.first_name',
                                        )}
                                        error={errors.first_name}
                                        autoComplete="given-name"
                                        value={data.first_name}
                                        onChange={(value) =>
                                            setData('first_name', value)
                                        }
                                    />
                                    <Field
                                        label={t(
                                            'storefront.checkout.fields.middle_name',
                                        )}
                                        optional
                                        error={errors.middle_name}
                                        autoComplete="additional-name"
                                        value={data.middle_name}
                                        onChange={(value) =>
                                            setData('middle_name', value)
                                        }
                                    />
                                    <Field
                                        label={t(
                                            'storefront.checkout.fields.email',
                                        )}
                                        optional
                                        hint={t(
                                            'storefront.checkout.email_hint',
                                        )}
                                        error={errors.email}
                                        type="email"
                                        autoComplete="email"
                                        value={data.email}
                                        onChange={(value) =>
                                            setData('email', value)
                                        }
                                    />
                                </div>
                                <p className="mt-3 text-sm text-muted-foreground">
                                    {t('storefront.checkout.name_hint')}
                                </p>
                            </Section>

                            <Section
                                title={t('storefront.checkout.delivery.title')}
                            >
                                <ChoiceGroup
                                    name="delivery_method"
                                    options={deliveryMethods.map((method) => ({
                                        value: method,
                                        label: t(
                                            `storefront.checkout.delivery.methods.${method}`,
                                        ),
                                    }))}
                                    value={data.delivery_method}
                                    onChange={(value) =>
                                        setData('delivery_method', value)
                                    }
                                />

                                <div className="mt-5 grid gap-4 sm:grid-cols-6">
                                    <Field
                                        label={t(
                                            'storefront.checkout.fields.city',
                                        )}
                                        error={errors.city}
                                        className="sm:col-span-6"
                                        autoComplete="address-level2"
                                        value={data.city}
                                        onChange={(value) =>
                                            setData('city', value)
                                        }
                                    />
                                    {isCourier ? (
                                        <>
                                            <Field
                                                label={t(
                                                    'storefront.checkout.fields.street',
                                                )}
                                                error={errors.street}
                                                className="sm:col-span-4"
                                                autoComplete="address-line1"
                                                value={data.street}
                                                onChange={(value) =>
                                                    setData('street', value)
                                                }
                                            />
                                            <Field
                                                label={t(
                                                    'storefront.checkout.fields.house',
                                                )}
                                                error={errors.house}
                                                className="sm:col-span-1"
                                                value={data.house}
                                                onChange={(value) =>
                                                    setData('house', value)
                                                }
                                            />
                                            <Field
                                                label={t(
                                                    'storefront.checkout.fields.flat',
                                                )}
                                                error={errors.flat}
                                                className="sm:col-span-1"
                                                value={data.flat}
                                                onChange={(value) =>
                                                    setData('flat', value)
                                                }
                                            />
                                        </>
                                    ) : (
                                        <Field
                                            label={t(
                                                'storefront.checkout.fields.warehouse',
                                            )}
                                            error={errors.warehouse}
                                            className="sm:col-span-6"
                                            placeholder={t(
                                                data.delivery_method ===
                                                    'np_postomat'
                                                    ? 'storefront.checkout.delivery.postomat_placeholder'
                                                    : 'storefront.checkout.delivery.warehouse_placeholder',
                                            )}
                                            value={data.warehouse}
                                            onChange={(value) =>
                                                setData('warehouse', value)
                                            }
                                        />
                                    )}
                                </div>
                                <p className="mt-3 text-sm text-muted-foreground">
                                    {t('storefront.checkout.delivery.cost')}
                                </p>
                            </Section>

                            <Section
                                title={t('storefront.checkout.payment.title')}
                            >
                                <ChoiceGroup
                                    name="payment_method"
                                    options={paymentMethods.map((method) => ({
                                        value: method,
                                        label: t(
                                            `storefront.checkout.payment.methods.${method}`,
                                        ),
                                        hint:
                                            method === 'card'
                                                ? t(
                                                      'storefront.checkout.payment.card_hint',
                                                  )
                                                : undefined,
                                    }))}
                                    value={data.payment_method}
                                    onChange={(value) =>
                                        setData('payment_method', value)
                                    }
                                />
                                {errors.payment_method && (
                                    <FieldError
                                        message={errors.payment_method}
                                    />
                                )}
                            </Section>

                            <Section>
                                <TextArea
                                    label={t(
                                        'storefront.checkout.fields.comment',
                                    )}
                                    optional
                                    error={errors.comment}
                                    value={data.comment}
                                    onChange={(value) =>
                                        setData('comment', value)
                                    }
                                />
                                <label className="mt-4 flex items-center gap-3 text-sm text-foreground">
                                    <input
                                        type="checkbox"
                                        checked={data.do_not_call}
                                        onChange={(event) =>
                                            setData(
                                                'do_not_call',
                                                event.target.checked,
                                            )
                                        }
                                        className="h-4 w-4 accent-primary"
                                    />
                                    {t('storefront.checkout.do_not_call')}
                                </label>

                                {/* Honeypot: off-screen, skipped by keyboard and screen readers. */}
                                <input
                                    type="text"
                                    name="website"
                                    value={data.website}
                                    onChange={(event) =>
                                        setData('website', event.target.value)
                                    }
                                    tabIndex={-1}
                                    autoComplete="off"
                                    aria-hidden="true"
                                    className="absolute -left-[9999px] h-px w-px opacity-0"
                                />
                            </Section>

                            {cartError && (
                                <div
                                    role="alert"
                                    tabIndex={-1}
                                    data-checkout-error
                                    className="flex items-start gap-3 rounded-2xl border border-destructive/30 bg-destructive/5 p-4 text-sm text-destructive"
                                >
                                    <AlertCircle className="mt-0.5 h-4 w-4 shrink-0" />
                                    <span>
                                        {cartError}{' '}
                                        <Link
                                            href={localized(cartPage())}
                                            className="underline"
                                        >
                                            {t('storefront.cart.view_cart')}
                                        </Link>
                                    </span>
                                </div>
                            )}

                            <p className="text-sm text-muted-foreground">
                                <Consent legal={legal} />
                            </p>

                            <button
                                type="submit"
                                disabled={processing || !cart.canCheckOut}
                                className="vio-transition w-full rounded-full bg-primary py-4 font-medium text-primary-foreground hover:bg-primary/90 disabled:cursor-not-allowed disabled:opacity-50 disabled:hover:bg-primary"
                            >
                                {processing
                                    ? t('storefront.checkout.processing')
                                    : t('storefront.checkout.submit', {
                                          total: formatMoney(cart.total),
                                      })}
                            </button>
                        </form>

                        <aside className="vio-shadow order-1 space-y-5 rounded-3xl bg-card p-6 lg:sticky lg:top-28 lg:order-2">
                            <div className="flex items-baseline justify-between">
                                <h2 className="font-serif text-2xl text-foreground">
                                    {t('storefront.checkout.summary')}
                                </h2>
                                <Link
                                    href={localized(cartPage())}
                                    className="text-sm text-primary hover:underline"
                                >
                                    {t('storefront.checkout.edit_cart')}
                                </Link>
                            </div>

                            <ul className="space-y-4">
                                {cart.lines.map((line) => (
                                    <li
                                        key={line.id}
                                        className="flex gap-3 text-sm"
                                    >
                                        <div className="relative h-14 w-14 shrink-0 overflow-hidden rounded-lg bg-muted">
                                            <ProductImage
                                                image={line.image}
                                                name={line.name}
                                                sizes="56px"
                                                className="absolute inset-0 h-full w-full object-cover"
                                            />
                                        </div>
                                        <div className="min-w-0 flex-1">
                                            <p className="font-medium text-foreground">
                                                {line.name}
                                            </p>
                                            <p className="text-muted-foreground">
                                                {[line.size, line.grind]
                                                    .filter(Boolean)
                                                    .join(' · ')}
                                                {' · '}
                                                {line.quantity} ×{' '}
                                                {formatMoney(line.unitPrice)}
                                            </p>
                                            {line.problem !== null && (
                                                <p className="text-destructive">
                                                    {t(
                                                        `storefront.cart.problems.${line.problem}`,
                                                        {
                                                            count: line.maxQuantity,
                                                        },
                                                    )}
                                                </p>
                                            )}
                                        </div>
                                        <span className="font-medium whitespace-nowrap text-foreground">
                                            {formatMoney(line.total)}
                                        </span>
                                    </li>
                                ))}
                            </ul>

                            <MinOrderProgress cart={cart} />
                            <CartTotals cart={cart} />
                        </aside>
                    </div>
                </div>
            </main>

            <Footer />
        </>
    );
}

function Section({ title, children }: { title?: string; children: ReactNode }) {
    return (
        <section className="vio-shadow rounded-3xl bg-card p-6">
            {title && (
                <h2 className="mb-5 font-serif text-2xl text-foreground">
                    {title}
                </h2>
            )}
            {children}
        </section>
    );
}

const inputClass =
    'vio-transition w-full rounded-xl border border-border bg-background px-4 py-3 text-base text-foreground placeholder:text-muted-foreground/70 focus:border-primary focus:outline-none aria-invalid:border-destructive';

type FieldProps = Omit<
    InputHTMLAttributes<HTMLInputElement>,
    'onChange' | 'value'
> & {
    label: string;
    value: string;
    onChange: (value: string) => void;
    error?: string;
    hint?: string;
    optional?: boolean;
};

function Field({
    label,
    value,
    onChange,
    error,
    hint,
    optional = false,
    className,
    ...props
}: FieldProps) {
    const id = useId();
    const describedBy =
        [error && `${id}-error`, hint && `${id}-hint`]
            .filter(Boolean)
            .join(' ') || undefined;

    return (
        <div className={className}>
            <FieldLabel htmlFor={id} label={label} optional={optional} />
            <input
                id={id}
                value={value}
                onChange={(event) => onChange(event.target.value)}
                aria-invalid={error ? true : undefined}
                aria-describedby={describedBy}
                required={!optional}
                className={inputClass}
                {...props}
            />
            {hint && !error && (
                <p
                    id={`${id}-hint`}
                    className="mt-1.5 text-xs text-muted-foreground"
                >
                    {hint}
                </p>
            )}
            {error && <FieldError id={`${id}-error`} message={error} />}
        </div>
    );
}

function TextArea({
    label,
    value,
    onChange,
    error,
    optional = false,
}: Omit<FieldProps, 'hint'>) {
    const id = useId();

    return (
        <div>
            <FieldLabel htmlFor={id} label={label} optional={optional} />
            <textarea
                id={id}
                rows={3}
                maxLength={1000}
                value={value}
                onChange={(event) => onChange(event.target.value)}
                aria-invalid={error ? true : undefined}
                aria-describedby={error ? `${id}-error` : undefined}
                className={cn(inputClass, 'resize-y')}
            />
            {error && <FieldError id={`${id}-error`} message={error} />}
        </div>
    );
}

function FieldLabel({
    htmlFor,
    label,
    optional,
}: {
    htmlFor: string;
    label: string;
    optional: boolean;
}) {
    const { t } = useTrans();

    return (
        <label
            htmlFor={htmlFor}
            className="mb-1.5 block text-sm font-medium text-foreground"
        >
            {label}
            {optional && (
                <span className="font-normal text-muted-foreground">
                    {' '}
                    ({t('storefront.checkout.optional')})
                </span>
            )}
        </label>
    );
}

function FieldError({ id, message }: { id?: string; message: string }) {
    return (
        <p id={id} className="mt-1.5 text-sm text-destructive">
            {message}
        </p>
    );
}

function ChoiceGroup<T extends string>({
    name,
    options,
    value,
    onChange,
}: {
    name: string;
    options: { value: T; label: string; hint?: string }[];
    value: T;
    onChange: (value: T) => void;
}) {
    return (
        <div className="grid gap-3 sm:grid-cols-3">
            {options.map((option) => (
                <label
                    key={option.value}
                    className={cn(
                        'vio-transition flex cursor-pointer flex-col rounded-2xl border px-4 py-3 text-sm',
                        value === option.value
                            ? 'border-primary bg-primary/5 text-foreground'
                            : 'border-border text-foreground/80 hover:border-primary/50',
                    )}
                >
                    <span className="flex items-center gap-2 font-medium">
                        <input
                            type="radio"
                            name={name}
                            value={option.value}
                            checked={value === option.value}
                            onChange={() => onChange(option.value)}
                            className="accent-primary"
                        />
                        {option.label}
                    </span>
                    {option.hint && (
                        <span className="mt-1 pl-6 text-xs text-muted-foreground">
                            {option.hint}
                        </span>
                    )}
                </label>
            ))}
        </div>
    );
}

/** The consent sentence with links to the offer and privacy pages. */
function Consent({ legal }: { legal: CheckoutPageProps['legal'] }) {
    const { t } = useTrans();
    const links: Record<string, { label: string; href: string | null }> = {
        ':offer': { label: t('storefront.checkout.offer'), href: legal.offer },
        ':privacy': {
            label: t('storefront.checkout.privacy'),
            href: legal.privacy,
        },
    };

    return t('storefront.checkout.consent')
        .split(/(:offer|:privacy)/)
        .map((part, index) => {
            const link = links[part];

            if (link === undefined) {
                return part;
            }

            return link.href === null ? (
                link.label
            ) : (
                <Link
                    key={index}
                    href={link.href}
                    className="text-primary underline"
                >
                    {link.label}
                </Link>
            );
        });
}
