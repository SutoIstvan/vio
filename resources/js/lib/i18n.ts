import type { Dictionary, Replacements } from '@/types';

/**
 * Translation helpers that behave like Laravel's __() and trans_choice(),
 * so the same lang/{locale}/*.php strings work on both sides.
 */

export function translate(
    dictionary: Dictionary,
    key: string,
    replacements: Replacements = {},
): string {
    return makeReplacements(dictionary[key] ?? key, replacements);
}

export function translateChoice(
    dictionary: Dictionary,
    locale: string,
    key: string,
    count: number,
    replacements: Replacements = {},
): string {
    const line = selectPluralForm(dictionary[key] ?? key, count, locale);

    return makeReplacements(line, { count, ...replacements });
}

const CONDITION = /^[{[]([^[\]{}]*)[}\]]/s;

/**
 * Port of Illuminate\Translation\MessageSelector::choose(): explicit
 * "{0}" / "[2,*]" conditions win, otherwise the locale plural rule picks
 * the form ("товар|товари|товарів").
 */
export function selectPluralForm(
    line: string,
    count: number,
    locale: string,
): string {
    const segments = line.split('|');

    for (const segment of segments) {
        const value = extractConditional(segment, count);

        if (value !== null) {
            return value.trim();
        }
    }

    const forms = segments.map((segment) => segment.replace(CONDITION, ''));

    if (forms.length === 1) {
        return forms[0].trim();
    }

    const form = forms[pluralIndex(locale, count)] ?? forms[0];

    return form.trim();
}

function extractConditional(segment: string, count: number): string | null {
    const match = CONDITION.exec(segment);

    if (!match) {
        return null;
    }

    const condition = match[1];
    const value = segment.slice(match[0].length);

    if (condition.includes(',')) {
        const [from, to] = condition.split(',', 2);

        if (to === '*' && count >= Number(from)) {
            return value;
        }

        if (from === '*' && count <= Number(to)) {
            return value;
        }

        if (count >= Number(from) && count <= Number(to)) {
            return value;
        }
    }

    return condition === String(count) ? value : null;
}

/** Same rules as Laravel's MessageSelector::getPluralIndex(). */
export function pluralIndex(locale: string, count: number): number {
    switch (locale.replace('-', '_').split('_')[0]) {
        case 'uk':
        case 'ru':
        case 'be':
            if (count % 10 === 1 && count % 100 !== 11) {
                return 0;
            }

            return count % 10 >= 2 &&
                count % 10 <= 4 &&
                (count % 100 < 10 || count % 100 >= 20)
                ? 1
                : 2;
        default:
            return count === 1 ? 0 : 1;
    }
}

const ucfirst = (value: string): string =>
    value.charAt(0).toUpperCase() + value.slice(1);

/**
 * Port of Translator::makeReplacements(): ":name", ":Name" and ":NAME"
 * placeholders, replaced in a single pass (like PHP's strtr).
 */
function makeReplacements(line: string, replacements: Replacements): string {
    const map = new Map<string, string>();

    for (const [key, raw] of Object.entries(replacements)) {
        const value = String(raw);

        map.set(`:${ucfirst(key)}`, ucfirst(value));
        map.set(`:${key.toUpperCase()}`, value.toUpperCase());
        map.set(`:${key}`, value);
    }

    if (map.size === 0) {
        return line;
    }

    const pattern = [...map.keys()]
        .sort((a, b) => b.length - a.length)
        .map((key) => key.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'))
        .join('|');

    return line.replace(
        new RegExp(pattern, 'g'),
        (placeholder) => map.get(placeholder) ?? placeholder,
    );
}
