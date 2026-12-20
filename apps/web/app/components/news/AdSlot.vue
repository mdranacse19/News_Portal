<script setup lang="ts">
import type { AdsResponse } from '~/types/api';

/**
 * One ad placement. Loads when it nears the viewport and shows, in order:
 * the highest-priority direct ad, else a house banner, else the AdSense unit
 * configured for the placement. Third-party code (HTML ads, AdSense) needs
 * consent; image ads and banners are first-party.
 */
const props = defineProps<{ placement: string }>();

const root = ref<HTMLElement | null>(null);
const response = ref<AdsResponse['data'] | null>(null);
const loaded = ref(false);
const counted = new Set<number>();

const { $api } = useNuxtApp();
const { locale, t } = useI18n();
const config = useRuntimeConfig();
const { allowed } = useConsent();
const adsense = useAdsense();

const fill = computed(() =>
    chooseAdFill(response.value, {
        thirdParty: allowed.value,
        adsense: adsense.available.value,
        fallbackSlot: adsense.slotFor(props.placement),
    }),
);

/**
 * Height of the creative the place is designed for. While a configured
 * AdSense unit is loading the space is held, so the page does not jump.
 */
const TALL_PLACEMENTS = ['sidebar_top', 'sidebar_bottom', 'article_inline'];
const creativeHeight = computed(() => (TALL_PLACEMENTS.includes(props.placement) ? 250 : 90));
const reserve = computed(() => !loaded.value && allowed.value && adsense.available.value && !!adsense.slotFor(props.placement));

const adsenseSlot = computed(() => {
    const current = fill.value;

    if (current?.kind === 'adsense') {
        return current.slot;
    }

    return current?.kind === 'ad' && current.ad.type === 'adsense' ? current.ad.adsense_slot : null;
});

async function load(): Promise<void> {
    const device = window.matchMedia('(max-width: 767px)').matches ? 'mobile' : 'desktop';

    try {
        const result = await $api<AdsResponse>(`/ads/${props.placement}`, { query: { locale: locale.value, device } });
        response.value = result.data;
    } catch {
        response.value = null;
    } finally {
        loaded.value = true;
    }
}

function track(id: number, action: 'impression' | 'click'): void {
    const url = `${config.public.apiBase}/ads/${id}/${action}`;

    if (action === 'click' && navigator.sendBeacon?.(url)) {
        return;
    }

    $api(`/ads/${id}/${action}`, { method: 'POST', keepalive: true }).catch(() => {});
}

watch(fill, (current) => {
    if (current?.kind === 'ad' && !counted.has(current.ad.id)) {
        counted.add(current.ad.id);
        track(current.ad.id, 'impression');
    }
});

watch(adsenseSlot, async (slot) => {
    if (!slot) {
        return;
    }

    adsense.requested.value = true;
    await nextTick();

    try {
        const w = window as Window & { adsbygoogle?: unknown[] };
        (w.adsbygoogle = w.adsbygoogle || []).push({});
    } catch {
        // AdSense throws if the unit was already filled; nothing to do.
    }
});

let observer: IntersectionObserver | undefined;

onMounted(() => {
    if (!root.value || !('IntersectionObserver' in window)) {
        load();

        return;
    }

    observer = new IntersectionObserver(
        (entries) => {
            if (entries.some((entry) => entry.isIntersecting)) {
                observer?.disconnect();
                load();
            }
        },
        { rootMargin: '300px 0px' },
    );
    observer.observe(root.value);
});

// Layout slots (header, footer) stay mounted across language switches.
watch(locale, () => response.value && load());

onBeforeUnmount(() => observer?.disconnect());
</script>

<template>
    <div
        ref="root"
        :data-placement="placement"
        :style="reserve ? { minHeight: `calc(${creativeHeight}px + 4rem)` } : undefined"
        data-test="ad-slot"
    >
        <aside v-if="fill" :aria-label="t('ads.label')" class="ad-slot">
            <p class="ad-slot__label">{{ t('ads.label') }}</p>

            <a
                v-if="fill.kind === 'ad' && fill.ad.type === 'image'"
                :href="fill.ad.link_url!"
                target="_blank"
                rel="sponsored noopener"
                class="block"
                @click="track(fill.ad.id, 'click')"
            >
                <img
                    :src="fill.ad.image!.url"
                    :width="fill.ad.image!.width ?? undefined"
                    :height="fill.ad.image!.height ?? undefined"
                    :alt="fill.ad.image!.alt || fill.ad.name"
                    loading="lazy"
                    class="mx-auto h-auto max-w-full"
                >
            </a>

            <NewsAdFrame v-else-if="fill.kind === 'ad' && fill.ad.type === 'html'" :id="fill.ad.id" :html="fill.ad.html!" :title="t('ads.label')" />

            <component
                :is="fill.banner.link_url ? 'a' : 'div'"
                v-else-if="fill.kind === 'banner'"
                :href="fill.banner.link_url ?? undefined"
                :target="fill.banner.link_url && fill.banner.open_in_new_tab ? '_blank' : undefined"
                :rel="fill.banner.link_url && fill.banner.open_in_new_tab ? 'noopener' : undefined"
                class="block"
            >
                <img
                    :src="fill.banner.image!.url"
                    :width="fill.banner.image!.width ?? undefined"
                    :height="fill.banner.image!.height ?? undefined"
                    :alt="fill.banner.image!.alt || fill.banner.title"
                    loading="lazy"
                    class="mx-auto h-auto max-w-full"
                >
            </component>

            <ins
                v-else-if="adsenseSlot"
                :key="adsenseSlot"
                class="adsbygoogle block"
                :style="{ minHeight: `${creativeHeight}px` }"
                :data-ad-client="adsense.config.value?.publisher_id ?? undefined"
                :data-ad-slot="adsenseSlot"
                data-ad-format="auto"
                data-full-width-responsive="true"
            />
        </aside>
    </div>
</template>
