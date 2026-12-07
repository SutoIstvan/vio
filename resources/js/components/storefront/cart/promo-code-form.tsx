import { useId, useState } from 'react';
import type { FormEvent } from 'react';
import { useTrans } from '@/hooks/use-trans';
import { useCart } from '../cart-context';

/**
 * "Have a promo code?" — collapsed until asked for, hidden while a code is
 * in the cart (it is shown, with a remove button, in the totals).
 */
export function PromoCodeForm() {
    const { t } = useTrans();
    const { cart, applyPromoCode, processing } = useCart();
    const [isOpen, setIsOpen] = useState(false);
    const [code, setCode] = useState('');
    const [error, setError] = useState<string | null>(null);
    const inputId = useId();

    if (cart.promo !== null) {
        return null;
    }

    if (!isOpen) {
        return (
            <button
                type="button"
                onClick={() => setIsOpen(true)}
                className="vio-transition text-sm text-primary hover:underline"
            >
                {t('storefront.cart.promo.toggle')}
            </button>
        );
    }

    const submit = (event: FormEvent) => {
        event.preventDefault();
        setError(null);
        applyPromoCode(code, {
            onSuccess: () => setCode(''),
            onError: (errors) => setError(errors.code ?? null),
        });
    };

    return (
        <form onSubmit={submit} noValidate>
            <label
                htmlFor={inputId}
                className="mb-2 block text-sm font-medium text-foreground"
            >
                {t('storefront.cart.promo.label')}
            </label>
            <div className="flex gap-2">
                <input
                    id={inputId}
                    value={code}
                    onChange={(event) => setCode(event.target.value)}
                    autoComplete="off"
                    autoCapitalize="characters"
                    spellCheck={false}
                    maxLength={64}
                    aria-invalid={error !== null}
                    aria-describedby={error ? `${inputId}-error` : undefined}
                    className="vio-transition min-w-0 flex-1 rounded-full border border-border bg-background px-5 py-3 text-sm uppercase placeholder:normal-case focus:border-primary focus:outline-none"
                />
                <button
                    type="submit"
                    disabled={code.trim() === '' || processing}
                    className="vio-transition rounded-full border border-primary px-5 py-3 text-sm font-medium text-primary hover:bg-primary hover:text-primary-foreground disabled:opacity-50 disabled:hover:bg-transparent disabled:hover:text-primary"
                >
                    {t('storefront.cart.promo.apply')}
                </button>
            </div>
            {error !== null && (
                <p
                    id={`${inputId}-error`}
                    className="mt-2 text-sm text-destructive"
                >
                    {error}
                </p>
            )}
        </form>
    );
}
