import { Clock } from 'lucide-react';
import { useTrans } from '@/hooks/use-trans';
import { cn } from '@/lib/utils';
import type { CartLine } from '@/types';

/**
 * "Під замовлення · 3–6 днів" (or "2 шт. під замовлення · …" when only
 * part of the line is on order).
 */
export function OnOrderNote({
    line,
    className,
}: {
    line: CartLine;
    className?: string;
}) {
    const { tc } = useTrans();

    if (line.onOrder === null) {
        return null;
    }

    const { quantity, days } = line.onOrder;
    const partly = quantity < line.quantity;

    return (
        <p
            className={cn(
                'flex items-start gap-1.5 text-sm text-amber-700',
                className,
            )}
        >
            <Clock className="mt-0.5 h-3.5 w-3.5 shrink-0" aria-hidden="true" />
            {tc(
                partly
                    ? 'storefront.on_order.line_partly'
                    : 'storefront.on_order.line',
                days.max,
                { quantity, min: days.min, max: days.max },
            )}
        </p>
    );
}
