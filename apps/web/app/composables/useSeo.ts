import type { Seo } from '~/types/api';

/**
 * Title, description, canonical, hreflang, Open Graph and Twitter tags from the
 * API's `meta.seo` block.
 */
export function useApiSeo(seo: MaybeRefOrGetter<Seo | null | undefined>): void {
    const value = computed(() => toValue(seo));

    useHead(() => {
        const current = value.value;

        if (!current) {
            return {};
        }

        return {
            title: current.title,
            titleTemplate: null,
            link: [
                { rel: 'canonical', href: current.canonical, key: 'canonical' },
                ...current.hreflang.map((link) => ({
                    rel: 'alternate' as const,
                    hreflang: link.hreflang,
                    href: link.href,
                    key: `alternate-${link.hreflang}`,
                })),
            ],
        };
    });

    useSeoMeta({
        description: () => value.value?.description ?? undefined,
        robots: () => value.value?.robots,
        ogType: () => (value.value?.og.type as 'website' | 'article' | 'profile' | undefined) ?? 'website',
        ogSiteName: () => value.value?.og.site_name,
        ogTitle: () => value.value?.og.title,
        ogDescription: () => value.value?.og.description ?? undefined,
        ogUrl: () => value.value?.og.url,
        ogLocale: () => value.value?.og.locale,
        ogLocaleAlternate: () => nonEmpty(value.value?.og.locale_alternate),
        ogImage: () => value.value?.og.image?.url,
        ogImageWidth: () => value.value?.og.image?.width ?? undefined,
        ogImageHeight: () => value.value?.og.image?.height ?? undefined,
        ogImageAlt: () => value.value?.og.image?.alt ?? undefined,
        twitterCard: () => (value.value?.twitter.card as 'summary' | 'summary_large_image' | undefined) ?? 'summary',
        twitterSite: () => value.value?.twitter.site ?? undefined,
        articlePublishedTime: () => value.value?.article?.published_time ?? undefined,
        articleModifiedTime: () => value.value?.article?.modified_time ?? undefined,
        articleSection: () => value.value?.article?.section ?? undefined,
        articleTag: () => nonEmpty(value.value?.article?.tags),
        articleAuthor: () => (value.value?.article?.author_url ? [value.value.article.author_url] : undefined),
    });
}

// Empty lists would render as empty meta tags.
function nonEmpty(list: string[] | undefined): string[] | undefined {
    return list?.length ? list : undefined;
}

/**
 * SEO for pages the API does not describe (contact, gallery index, errors).
 * The path is the same in every locale, apart from the prefix.
 */
export function useStaticSeo(options: {
    title: MaybeRefOrGetter<string>;
    description?: MaybeRefOrGetter<string | undefined>;
    robots?: MaybeRefOrGetter<string | undefined>;
}): void {
    const { locale, locales, t } = useI18n();
    const switchLocalePath = useSwitchLocalePath();
    const localePath = useLocalePath();
    const name = useSiteName();
    const siteUrl = useRuntimeConfig().public.siteUrl;

    const absolute = (path: string) => siteUrl.replace(/\/$/, '') + path;

    const seo = computed<Seo>(() => {
        const languages = locales.value.map((item) => ({
            hreflang: item.language ?? item.code,
            href: absolute(switchLocalePath(item.code) || localePath('/', item.code)),
        }));
        const current = locales.value.find((item) => item.code === locale.value);
        const siteName = name.value;
        const title = `${toValue(options.title)} | ${siteName}`;
        const description = toValue(options.description) ?? t('site.tagline');

        return {
            title,
            description,
            canonical: absolute(switchLocalePath(locale.value) || localePath('/')),
            robots: toValue(options.robots) ?? 'index, follow, max-image-preview:large',
            hreflang: [...languages, { hreflang: 'x-default', href: languages[0]!.href }],
            og: {
                type: 'website',
                site_name: siteName,
                title: toValue(options.title),
                description,
                url: absolute(switchLocalePath(locale.value) || localePath('/')),
                locale: (current?.language ?? locale.value).replace('-', '_'),
                locale_alternate: locales.value
                    .filter((item) => item.code !== locale.value)
                    .map((item) => (item.language ?? item.code).replace('-', '_')),
                image: null,
            },
            twitter: { card: 'summary', site: null },
            article: null,
        };
    });

    useApiSeo(seo);
}
