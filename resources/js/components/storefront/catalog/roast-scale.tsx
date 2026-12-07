import { useTrans } from '@/hooks/use-trans';
import { cn } from '@/lib/utils';
import type { RoastData } from '@/types';

const STEPS = [1, 2, 3, 4, 5];

/** Five beans from light to dark, filled up to the roast level. */
export function RoastScale({
    roast,
    className,
}: {
    roast: RoastData;
    className?: string;
}) {
    const { t } = useTrans();
    const label = t('storefront.catalog.roast', { roast: roast.label });

    return (
        <div className={cn('flex items-center gap-1', className)} title={label}>
            <span className="sr-only">{label}</span>
            {STEPS.map((step) => (
                <span
                    key={step}
                    aria-hidden="true"
                    className={cn(
                        'h-2 w-3.5 rounded-full',
                        step <= roast.step ? 'bg-primary/80' : 'bg-border',
                    )}
                />
            ))}
        </div>
    );
}
