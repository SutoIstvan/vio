import { useHttp } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { useLocalizedRoute } from '@/hooks/use-localized-route';
import { useTrans } from '@/hooks/use-trans';
import { formatMoney } from '@/lib/format';
import { estimate as estimateRoute } from '@/routes/checkout/np';
import type { DeliveryMethod } from '@/types';

/** Mirrors NovaPoshtaController::estimate(). */
type Estimate = { cost: number | null; date: string | null };

/**
 * Roughly what Nova Poshta will charge the buyer for the delivery and when
 * the parcel arrives, once a city is chosen; the general note otherwise.
 */
export function DeliveryEstimate({
    cityRef,
    method,
    cartTotal,
}: {
    cityRef: string;
    method: DeliveryMethod;
    /** The parcel's declared value and weight follow the cart. */
    cartTotal: number;
}) {
    const { t } = useTrans();
    const localized = useLocalizedRoute();
    const http = useHttp<Record<string, never>, Estimate>({});
    const [estimate, setEstimate] = useState<Estimate | null>(null);

    useEffect(() => {
        setEstimate(null);

        if (cityRef === '') {
            return;
        }

        http.get(localized(estimateRoute({ query: { city: cityRef, method } })))
            .then(setEstimate)
            .catch(() => undefined);

        return () => http.cancel();
        // `http` and `localized` are new objects on every render.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [cityRef, method, cartTotal]);

    return (
        <p className="mt-3 text-sm text-muted-foreground" aria-live="polite">
            {estimate?.cost != null
                ? t('storefront.checkout.delivery.estimate', {
                      cost: formatMoney(estimate.cost),
                  })
                : t('storefront.checkout.delivery.cost')}
            {estimate?.date != null && (
                <>
                    {' '}
                    {t('storefront.checkout.delivery.estimate_date', {
                        date: estimate.date,
                    })}
                </>
            )}
        </p>
    );
}
