/**
 * Display formatters for the storefront.
 *
 * Deliberately not using Intl.NumberFormat: Node (SSR) and browsers ship
 * different ICU data and may disagree on the group separator, which would
 * cause hydration mismatches. These outputs are byte-identical everywhere.
 */

/** Non-breaking space: keeps the amount and ₴ on one line. */
const NBSP = String.fromCharCode(0xa0);

/**
 * Money is stored as integer kopecks. 125000 → "1 250 ₴", 125050 → "1 250,50 ₴".
 */
export function formatMoney(kopecks: number): string {
    const absolute = Math.abs(Math.round(kopecks));
    const hryvnias = Math.floor(absolute / 100);
    const rest = absolute % 100;

    const grouped = String(hryvnias).replace(/\B(?=(\d{3})+(?!\d))/g, NBSP);
    const amount =
        rest === 0 ? grouped : `${grouped},${String(rest).padStart(2, '0')}`;

    return `${kopecks < 0 ? '−' : ''}${amount}${NBSP}₴`;
}

/**
 * "+380671234567" or "0671234567" → "+38 (067) 123-45-67". Anything that
 * is not a Ukrainian number is returned unchanged.
 */
export function formatPhone(phone: string): string {
    const match = /^(?:\+?38)?(0\d{2})(\d{3})(\d{2})(\d{2})$/.exec(
        phone.replace(/[^\d+]/g, ''),
    );

    return match
        ? `+38 (${match[1]}) ${match[2]}-${match[3]}-${match[4]}`
        : phone;
}
