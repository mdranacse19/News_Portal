import type { Article, Breadcrumb, Seo } from '~/types/api';

type JsonLd = Record<string, unknown>;

/**
 * Structured data for search engines, rendered server-side.
 */
export function useJsonLd(data: MaybeRefOrGetter<JsonLd | JsonLd[] | null | undefined>, key = 'json-ld-page'): void {
    useHead(() => {
        const value = toValue(data);

        if (!value) {
            return {};
        }

        return {
            script: [
                {
                    key,
                    type: 'application/ld+json',
                    // Escape "<" so a headline can never close the script tag.
                    innerHTML: JSON.stringify(value).replace(/</g, '\\u003c'),
                },
            ],
        };
    });
}

export function useSiteUrl() {
    const siteUrl = useRuntimeConfig().public.siteUrl.replace(/\/$/, '');

    return (path: string) =>
        siteUrl +
        path
            .split('/')
            .map((segment) => encodeURIComponent(decodeURIComponent(segment)))
            .join('/');
}

export function breadcrumbLd(crumbs: Breadcrumb[], absolute: (path: string) => string): JsonLd {
    return {
        '@context': 'https://schema.org',
        '@type': 'BreadcrumbList',
        itemListElement: crumbs.map((crumb, index) => ({
            '@type': 'ListItem',
            position: index + 1,
            name: crumb.name,
            item: absolute(crumb.url),
        })),
    };
}

export function newsArticleLd(article: Article, seo: Seo, absolute: (path: string) => string, logo: string): JsonLd {
    const image = article.image;

    return {
        '@context': 'https://schema.org',
        '@type': 'NewsArticle',
        mainEntityOfPage: { '@type': 'WebPage', '@id': seo.canonical },
        headline: article.title.slice(0, 110),
        description: seo.description ?? undefined,
        inLanguage: seo.og.locale.replace('_', '-'),
        image: image ? [image.hero, image.og, image.card] : undefined,
        datePublished: article.published_at ?? undefined,
        dateModified: article.updated_at ?? article.published_at ?? undefined,
        articleSection: article.category?.name,
        keywords: article.tags.map((tag) => tag.name).join(', ') || undefined,
        author: article.author
            ? {
                  '@type': 'Person',
                  name: article.author.name,
                  jobTitle: article.author.designation ?? undefined,
                  url: article.author.url ? absolute(article.author.url) : undefined,
              }
            : { '@type': 'Organization', name: seo.og.site_name },
        publisher: {
            '@type': 'NewsMediaOrganization',
            name: seo.og.site_name,
            logo: { '@type': 'ImageObject', url: logo },
        },
    };
}
