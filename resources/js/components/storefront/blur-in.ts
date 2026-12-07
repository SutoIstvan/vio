import type { CSSProperties } from 'react';
import { cn } from '@/lib/utils';

/**
 * Props for an element that stays hidden until `isVisible`, then plays the
 * `animate-blur-in` animation after `delay`. Spread onto the element:
 * `<h2 {...blurIn(isVisible, '0.4s', 'font-serif text-7xl')}>`.
 */
export function blurIn(
    isVisible: boolean,
    delay: string,
    className?: string,
): { className: string; style?: CSSProperties } {
    if (!isVisible) {
        return { className: cn(className, 'opacity-0') };
    }

    return {
        className: cn(className, 'animate-blur-in opacity-0'),
        style: { animationDelay: delay, animationFillMode: 'forwards' },
    };
}
