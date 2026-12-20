import { usePage } from '@inertiajs/vue3';
import type { ComputedRef } from 'vue';
import { computed } from 'vue';
import type { ContentLanguage } from '@/types';

/**
 * Editable content languages from Administration → Languages, with helpers
 * for names, text direction and BCP 47 tags.
 */
export function useContentLanguages(): {
    languages: ComputedRef<ContentLanguage[]>;
    names: ComputedRef<Record<string, string>>;
    listLabel: ComputedRef<string>;
    language: (code: string) => ContentLanguage | undefined;
    dir: (code: string) => 'ltr' | 'rtl';
    bcp47: (code: string) => string;
} {
    const page = usePage();
    const languages = computed(() => page.props.content.languages);
    const names = computed(() => page.props.content.localeNames);

    const language = (code: string): ContentLanguage | undefined =>
        languages.value.find((item) => item.code === code);

    const listLabel = computed(() => {
        const labels = languages.value.map((item) => item.name);

        return labels.length > 1
            ? `${labels.slice(0, -1).join(', ')} or ${labels[labels.length - 1]}`
            : (labels[0] ?? '');
    });

    return {
        languages,
        names,
        listLabel,
        language,
        dir: (code) => language(code)?.dir ?? 'ltr',
        bcp47: (code) => language(code)?.language ?? code,
    };
}
