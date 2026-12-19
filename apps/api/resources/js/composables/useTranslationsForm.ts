import { usePage } from '@inertiajs/vue3';
import type { Translations } from '@/types/content';

/**
 * An empty `translations` object with every content locale and field,
 * for "create" forms.
 */
export function emptyTranslations<F extends string>(
    fields: readonly F[],
): Translations<F> {
    const result: Translations<F> = {};

    for (const locale of usePage().props.content.locales) {
        result[locale] = Object.fromEntries(
            fields.map((field) => [field, null]),
        ) as Record<F, string | null>;
    }

    return result;
}
