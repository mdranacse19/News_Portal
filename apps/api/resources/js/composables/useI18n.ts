/**
 * The admin UI is English-only; content locales (bn/en) are handled per field.
 * Keys are English phrases, so `t()` only resolves a few named keys and
 * applies `:name` / `{name}` replacements.
 */
const NAMED: Record<string, string> = {
    'navigation.developer_console': 'Developer Console',
    'navigation.users': 'Users',
    'navigation.roles': 'Roles & Permissions',
};

export function translate(
    key: string,
    replace?: Record<string, string | number>,
): string {
    let text = NAMED[key] ?? key;

    for (const [name, value] of Object.entries(replace ?? {})) {
        text = text
            .replaceAll(`:${name}`, String(value))
            .replaceAll(`{${name}}`, String(value));
    }

    return text;
}

export function useI18n() {
    return { t: translate };
}
