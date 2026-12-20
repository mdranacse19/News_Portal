type Overrides = Record<string, string>;

/** `{ "nav.home": "…" }` → `{ nav: { home: "…" } }` for vue-i18n. */
function nest(flat: Overrides): Record<string, unknown> {
    const tree: Record<string, unknown> = {};

    for (const [key, value] of Object.entries(flat)) {
        const parts = key.split('.');
        let node = tree;

        for (const part of parts.slice(0, -1)) {
            const next = node[part];
            node = (typeof next === 'object' && next !== null ? next : (node[part] = {})) as Record<string, unknown>;
        }

        node[parts[parts.length - 1]!] = value;
    }

    return tree;
}

/**
 * Applies interface text edited in Administration → Languages → Interface
 * text on top of the bundled i18n/locales files. Fetched once per language on
 * the server and reused from the payload while hydrating.
 */
export default defineNuxtPlugin({
    name: 'interface-text',
    async setup(nuxtApp) {
        const i18n = nuxtApp.$i18n;
        const loaded = useState<Record<string, Overrides>>('interface-text', () => ({}));

        async function apply(code: string): Promise<void> {
            if (!(code in loaded.value)) {
                try {
                    const response = await nuxtApp.$api<{ data: Overrides }>('/interface', { query: { locale: code } });
                    loaded.value = { ...loaded.value, [code]: response.data ?? {} };
                } catch {
                    loaded.value = { ...loaded.value, [code]: {} };
                }
            }

            const overrides = loaded.value[code] ?? {};

            if (Object.keys(overrides).length > 0) {
                i18n.mergeLocaleMessage(code, nest(overrides));
            }
        }

        await apply(i18n.locale.value);

        nuxtApp.hook('i18n:localeSwitched', ({ newLocale }) => apply(newLocale));
    },
});
