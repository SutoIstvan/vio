import { Link } from '@inertiajs/react';
import { CheckCircle2, Clock, Phone, PhoneOff, Truck } from 'lucide-react';
import type { ReactNode } from 'react';
import { Footer } from '@/components/storefront/footer';
import { Header } from '@/components/storefront/header';
import { useLocalizedRoute } from '@/hooks/use-localized-route';
import { useTrans } from '@/hooks/use-trans';
import { formatMoney, formatPhone } from '@/lib/format';
import { shop } from '@/routes';
import type { OrderConfirmation, OrderPart } from '@/types';

/** "Thank you" page of a placed order (noindex). */
export default function OrderConfirmationPage({
    order,
}: {
    order: OrderConfirmation;
}) {
    const { t, tc } = useTrans();
    const localized = useLocalizedRoute();
    // Goods on order wait in this order or in a part split off from it.
    const onOrderDays =
        [order, ...order.parts].find((part) => part.onOrderDays !== null)
            ?.onOrderDays ?? null;

    return (
        <>
            <Header />

            <main className="pt-28 pb-24">
                <div className="mx-auto max-w-5xl px-6 lg:px-8">
                    <div className="mt-8 mb-10 text-center">
                        <CheckCircle2 className="mx-auto mb-4 h-12 w-12 text-primary" />
                        <h1 className="mb-3 font-serif text-4xl text-foreground md:text-5xl">
                            {t('storefront.order.thanks')}
                        </h1>
                        <p className="text-lg text-foreground">
                            {t('storefront.order.number', {
                                number: order.number,
                            })}
                        </p>
                        <p className="mt-2 text-muted-foreground">
                            {t('storefront.order.received')}
                        </p>
                        <span className="mt-4 inline-block rounded-full bg-muted px-4 py-1.5 text-sm text-foreground">
                            {t('storefront.order.status_label')}:{' '}
                            {t(`storefront.order.status.${order.status}`)}
                        </span>
                    </div>

                    <div className="grid gap-6 lg:grid-cols-[1fr_340px] lg:items-start">
                        <div className="space-y-6">
                            <section className="vio-shadow rounded-3xl bg-card p-6">
                                <h2 className="mb-5 font-serif text-2xl text-foreground">
                                    {t('storefront.order.items')}
                                </h2>
                                <OrderLines
                                    order={order}
                                    promoCode={order.promoCode}
                                />
                            </section>

                            {order.parts.map((part) => (
                                <section
                                    key={part.number}
                                    className="vio-shadow rounded-3xl bg-card p-6"
                                >
                                    <h2 className="mb-2 font-serif text-2xl text-foreground">
                                        {t('storefront.order.part.title', {
                                            number: part.number,
                                        })}
                                    </h2>
                                    {part.onOrderDays !== null && (
                                        <p className="mb-4 text-sm text-muted-foreground">
                                            {tc(
                                                'storefront.order.part.text',
                                                part.onOrderDays.max,
                                                { ...part.onOrderDays },
                                            )}
                                        </p>
                                    )}
                                    <OrderLines
                                        order={part}
                                        promoCode={order.promoCode}
                                    />
                                </section>
                            ))}
                        </div>

                        <div className="space-y-6">
                            <InfoCard title={t('storefront.order.recipient')}>
                                <p>{order.customer.name}</p>
                                <p>{formatPhone(order.customer.phone)}</p>
                                {order.customer.email && (
                                    <p>{order.customer.email}</p>
                                )}
                            </InfoCard>
                            <InfoCard title={t('storefront.order.delivery')}>
                                <p>
                                    {t(
                                        `storefront.checkout.delivery.methods.${order.deliveryMethod}`,
                                    )}
                                </p>
                                <p>{order.address}</p>
                            </InfoCard>
                            <InfoCard title={t('storefront.order.payment')}>
                                <p>
                                    {t(
                                        `storefront.checkout.payment.methods.${order.paymentMethod}`,
                                    )}
                                </p>
                            </InfoCard>
                        </div>
                    </div>

                    <section className="vio-shadow mt-6 rounded-3xl bg-card p-6">
                        <h2 className="mb-4 font-serif text-2xl text-foreground">
                            {t('storefront.order.next_steps')}
                        </h2>
                        <ul className="space-y-3 text-sm text-foreground">
                            {onOrderDays !== null ? (
                                // The manager always calls about goods on order.
                                <li className="flex gap-3">
                                    <Clock className="h-5 w-5 shrink-0 text-primary" />
                                    {tc(
                                        'storefront.order.steps.on_order',
                                        onOrderDays.max,
                                        { ...onOrderDays },
                                    )}
                                </li>
                            ) : (
                                <li className="flex gap-3">
                                    {order.doNotCall ? (
                                        <PhoneOff className="h-5 w-5 shrink-0 text-primary" />
                                    ) : (
                                        <Phone className="h-5 w-5 shrink-0 text-primary" />
                                    )}
                                    {t(
                                        order.doNotCall
                                            ? 'storefront.order.steps.no_call'
                                            : 'storefront.order.steps.call',
                                    )}
                                </li>
                            )}
                            <li className="flex gap-3">
                                <Truck className="h-5 w-5 shrink-0 text-primary" />
                                {t('storefront.order.steps.shipping')}
                            </li>
                        </ul>
                    </section>

                    <div className="mt-10 text-center">
                        <Link
                            href={localized(shop())}
                            className="vio-transition inline-block rounded-full bg-primary px-8 py-4 text-sm font-medium text-primary-foreground hover:bg-primary/90"
                        >
                            {t('storefront.order.continue')}
                        </Link>
                    </div>
                </div>
            </main>

            <Footer />
        </>
    );
}

/** Lines and totals of an order or of a part split off from it. */
function OrderLines({
    order,
    promoCode,
}: {
    order: OrderConfirmation | OrderPart;
    promoCode: string | null;
}) {
    const { t } = useTrans();
    // The manager calls to confirm prices of the goods on order.
    const isEstimate = order.status === 'awaiting_stock';

    return (
        <>
            <ul className="divide-y divide-border/50">
                {order.lines.map((line) => (
                    <li
                        key={line.id}
                        className="flex justify-between gap-4 py-3 text-sm"
                    >
                        <div>
                            <p className="font-medium text-foreground">
                                {line.name}
                            </p>
                            <p className="text-muted-foreground">
                                {[line.size, line.grind]
                                    .filter(Boolean)
                                    .join(' · ')}
                                {' · '}
                                {line.quantity} × {formatMoney(line.unitPrice)}
                            </p>
                            {line.onOrder && (
                                <p className="mt-1 flex items-center gap-1.5 text-amber-700">
                                    <Clock
                                        className="h-3.5 w-3.5 shrink-0"
                                        aria-hidden="true"
                                    />
                                    {t('storefront.on_order.badge')}
                                </p>
                            )}
                        </div>
                        <span className="font-medium whitespace-nowrap text-foreground">
                            {formatMoney(line.total)}
                        </span>
                    </li>
                ))}
            </ul>

            <dl className="mt-4 space-y-2 border-t border-border/50 pt-4 text-sm">
                <div className="flex justify-between text-muted-foreground">
                    <dt>{t('storefront.cart.subtotal')}</dt>
                    <dd>{formatMoney(order.subtotal)}</dd>
                </div>
                {order.discount > 0 && (
                    <div className="flex justify-between text-muted-foreground">
                        <dt>
                            {t('storefront.cart.discount')}
                            {promoCode && ` (${promoCode})`}
                        </dt>
                        <dd>−{formatMoney(order.discount)}</dd>
                    </div>
                )}
                <div className="flex justify-between gap-4 text-muted-foreground">
                    <dt>{t('storefront.cart.shipping')}</dt>
                    <dd className="text-right">
                        {t('storefront.cart.shipping_note')}
                    </dd>
                </div>
                <div className="flex justify-between text-base font-medium text-foreground">
                    <dt>
                        {t(
                            isEstimate
                                ? 'storefront.on_order.estimated_total'
                                : 'storefront.cart.total',
                        )}
                    </dt>
                    <dd>{formatMoney(order.total)}</dd>
                </div>
            </dl>

            {isEstimate && (
                <p className="mt-3 text-xs text-muted-foreground">
                    {t('storefront.on_order.call_note')}
                </p>
            )}
        </>
    );
}

function InfoCard({ title, children }: { title: string; children: ReactNode }) {
    return (
        <section className="vio-shadow rounded-3xl bg-card p-6 text-sm text-foreground">
            <h2 className="mb-3 text-xs font-medium tracking-wide text-muted-foreground uppercase">
                {title}
            </h2>
            <div className="space-y-1">{children}</div>
        </section>
    );
}
