import { useEffect, useRef, useState } from 'react';

/**
 * Returns a ref and a flag that flips to `true` the first time the element
 * scrolls into view (it never flips back), for one-shot reveal animations.
 */
export function useInView<T extends Element = HTMLDivElement>(threshold = 0.1) {
    const ref = useRef<T>(null);
    const [isInView, setIsInView] = useState(false);

    useEffect(() => {
        const element = ref.current;

        if (!element) {
            return;
        }

        const observer = new IntersectionObserver(
            ([entry]) => {
                if (entry.isIntersecting) {
                    setIsInView(true);
                    observer.disconnect();
                }
            },
            { threshold },
        );

        observer.observe(element);

        return () => observer.disconnect();
    }, [threshold]);

    return [ref, isInView] as const;
}
