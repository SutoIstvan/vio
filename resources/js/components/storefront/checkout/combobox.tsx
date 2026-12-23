import { useHttp } from '@inertiajs/react';
import { ChevronDown, LoaderCircle } from 'lucide-react';
import { useEffect, useId, useRef, useState } from 'react';
import type { KeyboardEvent } from 'react';
import { useTrans } from '@/hooks/use-trans';
import { cn } from '@/lib/utils';

export type ComboboxOption = {
    value: string;
    label: string;
    /** A second line, e.g. the region of a village. */
    hint?: string | null;
};

type ComboboxProps<TResponse> = {
    label: string;
    placeholder?: string;
    error?: string;
    /** Shown instead of the suggestions while the field can't be used yet. */
    disabledText?: string;
    selected: ComboboxOption | null;
    onSelect: (option: ComboboxOption | null) => void;
    /** The address that answers with suggestions for what was typed. */
    url: (query: string) => string;
    options: (response: TResponse) => ComboboxOption[];
    /** Characters to type before searching; 0 shows suggestions on focus. */
    minLength?: number;
    /**
     * Keep what was typed when nothing is picked (the street, when Nova
     * Poshta doesn't know it): called with the text as the buyer types.
     */
    onType?: (text: string) => void;
    /** Under the field while nothing is picked from the list. */
    hint?: string;
    className?: string;
};

const DEBOUNCE_MS = 200;

/**
 * A text field with suggestions from the server (ARIA combobox pattern):
 * arrows move through the list, Enter picks, Escape closes.
 */
export function Combobox<TResponse>({
    label,
    placeholder,
    error,
    disabledText,
    selected,
    onSelect,
    url,
    options: toOptions,
    minLength = 0,
    onType,
    hint,
    className,
}: ComboboxProps<TResponse>) {
    const { t } = useTrans();
    const id = useId();
    const listId = `${id}-list`;
    const http = useHttp<Record<string, never>, TResponse>({});
    const timer = useRef<ReturnType<typeof setTimeout> | undefined>(undefined);
    const [query, setQuery] = useState(selected?.label ?? '');
    const [options, setOptions] = useState<ComboboxOption[] | null>(null);
    const [open, setOpen] = useState(false);
    const [active, setActive] = useState(0);
    const disabled = disabledText !== undefined;

    useEffect(() => () => clearTimeout(timer.current), []);

    // A choice made elsewhere (or cleared) shows in the field.
    useEffect(() => {
        setQuery(selected?.label ?? '');
    }, [selected?.value, selected?.label]);

    const search = (text: string) => {
        clearTimeout(timer.current);

        if (text.trim().length < minLength) {
            http.cancel();
            setOptions(null);

            return;
        }

        timer.current = setTimeout(() => {
            http.cancel();
            http.get(url(text.trim()))
                .then((response) => {
                    setOptions(toOptions(response));
                    setActive(0);
                })
                .catch(() => undefined);
        }, DEBOUNCE_MS);
    };

    const type = (text: string) => {
        setQuery(text);
        setOpen(true);
        onType?.(text);

        if (selected !== null) {
            onSelect(null);
        }

        search(text);
    };

    const pick = (option: ComboboxOption) => {
        onSelect(option);
        setQuery(option.label);
        setOpen(false);
    };

    const keyDown = (event: KeyboardEvent<HTMLInputElement>) => {
        const count = options?.length ?? 0;

        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();

            if (!open) {
                setOpen(true);

                return;
            }

            if (count > 0) {
                setActive(
                    (current) =>
                        (current +
                            (event.key === 'ArrowDown' ? 1 : -1) +
                            count) %
                        count,
                );
            }
        } else if (event.key === 'Enter' && open && options?.[active]) {
            event.preventDefault();
            pick(options[active]);
        } else if (event.key === 'Escape' && open) {
            event.preventDefault();
            setOpen(false);
        }
    };

    const showList = open && !disabled && (options !== null || http.processing);
    const describedBy =
        [error && `${id}-error`, hint && `${id}-hint`]
            .filter(Boolean)
            .join(' ') || undefined;

    return (
        <div className={cn('relative', className)}>
            <label
                htmlFor={id}
                className="mb-1.5 block text-sm font-medium text-foreground"
            >
                {label}
            </label>
            <div className="relative">
                <input
                    id={id}
                    type="text"
                    role="combobox"
                    autoComplete="off"
                    aria-autocomplete="list"
                    aria-expanded={showList}
                    aria-controls={listId}
                    aria-activedescendant={
                        showList && options?.[active]
                            ? `${id}-option-${active}`
                            : undefined
                    }
                    aria-invalid={error ? true : undefined}
                    aria-describedby={describedBy}
                    disabled={disabled}
                    placeholder={disabled ? disabledText : placeholder}
                    value={query}
                    onChange={(event) => type(event.target.value)}
                    onFocus={(event) => {
                        event.target.select();
                        setOpen(true);

                        if (options === null) {
                            search(selected === null ? query : '');
                        }
                    }}
                    onBlur={() => setOpen(false)}
                    onKeyDown={keyDown}
                    className="vio-transition w-full rounded-xl border border-border bg-background py-3 pr-10 pl-4 text-base text-foreground placeholder:text-muted-foreground/70 focus:border-primary focus:outline-none disabled:cursor-not-allowed disabled:opacity-60 aria-invalid:border-destructive"
                />
                <span className="pointer-events-none absolute inset-y-0 right-3 flex items-center text-muted-foreground">
                    {http.processing ? (
                        <LoaderCircle className="h-4 w-4 animate-spin" />
                    ) : (
                        <ChevronDown className="h-4 w-4" />
                    )}
                </span>
            </div>

            {showList && (
                <ul
                    id={listId}
                    role="listbox"
                    aria-label={label}
                    className="vio-shadow absolute z-20 mt-2 max-h-72 w-full overflow-y-auto rounded-2xl border border-border bg-card p-1.5"
                >
                    {options === null ||
                    (options.length === 0 && http.processing) ? (
                        <li className="px-3 py-2.5 text-sm text-muted-foreground">
                            {t('storefront.checkout.delivery.searching')}
                        </li>
                    ) : options.length === 0 ? (
                        <li className="px-3 py-2.5 text-sm text-muted-foreground">
                            {t('storefront.checkout.delivery.nothing_found')}
                        </li>
                    ) : (
                        options.map((option, index) => (
                            <li
                                key={option.value}
                                id={`${id}-option-${index}`}
                                role="option"
                                aria-selected={index === active}
                                // Keeps the focus in the field until the click lands.
                                onMouseDown={(event) => event.preventDefault()}
                                onClick={() => pick(option)}
                                onMouseEnter={() => setActive(index)}
                                className={cn(
                                    'cursor-pointer rounded-xl px-3 py-2.5 text-sm text-foreground',
                                    index === active && 'bg-primary/10',
                                )}
                            >
                                {option.label}
                                {option.hint && (
                                    <span className="block text-xs text-muted-foreground">
                                        {option.hint}
                                    </span>
                                )}
                            </li>
                        ))
                    )}
                </ul>
            )}

            {hint && !error && (
                <p
                    id={`${id}-hint`}
                    className="mt-1.5 text-xs text-muted-foreground"
                >
                    {hint}
                </p>
            )}
            {error && (
                <p
                    id={`${id}-error`}
                    className="mt-1.5 text-sm text-destructive"
                >
                    {error}
                </p>
            )}
        </div>
    );
}
