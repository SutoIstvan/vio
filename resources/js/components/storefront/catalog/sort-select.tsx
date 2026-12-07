import { router } from '@inertiajs/react';
import { ChevronDown } from 'lucide-react';
import { useId } from 'react';
import { useTrans } from '@/hooks/use-trans';
import type { Listing } from '@/types';

/** Sorting is a page state of its own: each option is a server-built URL. */
export function SortSelect({ options }: { options: Listing['sortOptions'] }) {
    const { t } = useTrans();
    const id = useId();
    const selected = options.find((option) => option.selected) ?? options[0];

    return (
        <div className="flex items-center gap-2">
            <label
                htmlFor={id}
                className="hidden text-sm text-muted-foreground sm:block"
            >
                {t('storefront.catalog.sort_label')}
            </label>
            <div className="relative">
                <select
                    id={id}
                    value={selected?.value}
                    onChange={(event) => {
                        const option = options.find(
                            (candidate) =>
                                candidate.value === event.target.value,
                        );

                        if (option) {
                            router.visit(option.href, { preserveScroll: true });
                        }
                    }}
                    className="vio-transition vio-shadow cursor-pointer appearance-none rounded-full bg-card py-2.5 pr-10 pl-4 text-sm text-foreground outline-none focus-visible:ring-2 focus-visible:ring-primary/40"
                >
                    {options.map((option) => (
                        <option key={option.value} value={option.value}>
                            {t(`storefront.catalog.sort.${option.value}`)}
                        </option>
                    ))}
                </select>
                <ChevronDown className="pointer-events-none absolute top-1/2 right-4 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
            </div>
        </div>
    );
}
