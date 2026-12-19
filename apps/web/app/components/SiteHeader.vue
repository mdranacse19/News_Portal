<script setup lang="ts">
/**
 * Masthead plus a sticky section bar. Supports Appearance Studio customizations:
 * uploaded light logo, localized site name/tagline, centered broadsheet masthead,
 * live Dhaka date strip, and custom utility links.
 */
const localePath = useLocalePath();
const { locale, t } = useI18n();
const { menu } = useCategories();
const site = useSite();
const now = useNow();
const { public: pubConfig } = useRuntimeConfig();
const route = useRoute();

const hidden = ref(false);
const elevated = ref(false);
const menuOpen = ref(false);

const theme = computed(() => site.value?.appearance?.theme);
const navConfig = computed(() => site.value?.appearance?.navigation);
const isCentered = computed(() => navConfig.value?.masthead_layout === 'centered');
const isSticky = computed(() => navConfig.value?.sticky_nav !== false);

const siteName = computed(() => theme.value?.site_name?.[locale.value] || t('site.name'));
const tagline = computed(() => theme.value?.tagline?.[locale.value] || t('site.tagline'));
const logoUrl = computed(() => theme.value?.logo_light_url || null);

const headerLinks = computed(() =>
    (navConfig.value?.header_links ?? []).filter((link) => link.url && (link.label[locale.value] || link.label.bn || link.label.en)),
);

const formattedDate = computed(() => {
    try {
        return new Intl.DateTimeFormat(locale.value === 'bn' ? 'bn-BD' : 'en-US', {
            weekday: 'long',
            year: 'numeric',
            month: 'long',
            day: 'numeric',
            timeZone: String(pubConfig.timezone || 'Asia/Dhaka'),
        }).format(new Date(now.value));
    } catch {
        return '';
    }
});

let lastY = 0;
let ticking = false;

function onScroll() {
    if (ticking || !isSticky.value) {
        return;
    }

    ticking = true;
    requestAnimationFrame(() => {
        const y = window.scrollY;

        elevated.value = y > 120;
        hidden.value = y > 240 && y > lastY + 4;

        if (y < lastY - 4 || y <= 240) {
            hidden.value = false;
        }

        lastY = y;
        ticking = false;
    });
}

onMounted(() => window.addEventListener('scroll', onScroll, { passive: true }));
onBeforeUnmount(() => window.removeEventListener('scroll', onScroll));

watch(
    () => route.fullPath,
    () => {
        menuOpen.value = false;
    },
);

function isActive(url: string) {
    return route.path === url || route.path.startsWith(`${url}/`);
}

function linkLabel(label: Record<string, string | null>): string {
    return label[locale.value] || label.bn || label.en || '';
}

function isExternalUrl(url: string): boolean {
    return /^https?:\/\//.test(url);
}
</script>

<template>
    <header>
        <div v-if="navConfig?.show_date_bar || headerLinks.length" class="border-b border-rule bg-wash text-xs text-muted">
            <div class="container-news flex flex-wrap items-center justify-between gap-2 py-1.5">
                <span v-if="navConfig?.show_date_bar" class="font-medium">{{ formattedDate }}</span>
                <span v-else />
                <nav v-if="headerLinks.length" class="flex flex-wrap items-center gap-4">
                    <template v-for="(item, idx) in headerLinks" :key="idx">
                        <a
                            v-if="isExternalUrl(item.url)"
                            :href="item.url"
                            :target="item.new_tab ? '_blank' : undefined"
                            :rel="item.new_tab ? 'noopener noreferrer' : undefined"
                            class="font-medium hover:text-brand"
                        >
                            {{ linkLabel(item.label) }}
                        </a>
                        <NuxtLink v-else :to="localePath(item.url)" class="font-medium hover:text-brand">
                            {{ linkLabel(item.label) }}
                        </NuxtLink>
                    </template>
                </nav>
            </div>
        </div>

        <div class="border-b border-rule bg-paper">
            <div class="container-news flex h-16 items-center justify-between gap-4 md:h-20">
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        class="-ml-2 flex h-10 w-10 items-center justify-center text-ink hover:text-brand lg:hidden"
                        :aria-label="$t('nav.openMenu')"
                        aria-haspopup="dialog"
                        :aria-expanded="menuOpen"
                        data-test="menu-open"
                        @click="menuOpen = true"
                    >
                        <AppIcon name="menu" :size="24" />
                    </button>
                    <span v-if="isCentered" class="hidden w-20 lg:inline-block" aria-hidden="true" />
                </div>

                <NuxtLink
                    :to="localePath('/')"
                    class="flex items-center gap-3"
                    :class="{ 'mx-auto text-center': isCentered }"
                    data-test="masthead"
                >
                    <img v-if="logoUrl" :src="logoUrl" :alt="siteName" class="h-9 w-auto object-contain md:h-11" >
                    <template v-else>
                        <span
                            class="flex h-9 w-9 items-center justify-center bg-brand text-lg font-bold text-white md:h-11 md:w-11 md:text-xl"
                            aria-hidden="true"
                        >
                            {{ siteName.charAt(0).toUpperCase() || 'N' }}
                        </span>
                        <span class="flex flex-col leading-none" :class="{ 'items-center': isCentered }">
                            <span class="headline text-xl text-ink md:text-[1.75rem]">{{ siteName }}</span>
                            <span class="mt-1 hidden text-xs text-muted md:block">{{ tagline }}</span>
                        </span>
                    </template>
                </NuxtLink>

                <div class="flex items-center gap-2">
                    <NuxtLink
                        :to="localePath('/search')"
                        class="flex h-10 w-10 items-center justify-center text-ink hover:text-brand"
                        :aria-label="$t('nav.search')"
                        data-test="search-link"
                    >
                        <AppIcon name="search" :size="22" />
                    </NuxtLink>
                    <LocaleSwitcher class="hidden sm:flex" />
                </div>
            </div>
        </div>

        <div
            class="border-b border-rule bg-paper transition-[transform,box-shadow] duration-300 ease-out-soft"
            :class="[
                isSticky ? 'sticky top-0 z-40' : '',
                { '-translate-y-full': isSticky && hidden, 'shadow-sm': isSticky && elevated && !hidden },
            ]"
        >
            <nav :aria-label="$t('nav.main')" class="container-news">
                <ul
                    class="scrollbar-none -mx-1 flex overflow-x-auto"
                    :class="{ 'lg:justify-center': isCentered }"
                    data-test="category-nav"
                >
                    <li>
                        <NuxtLink
                            :to="localePath('/')"
                            class="block border-b-[3px] px-3 py-3 text-sm font-semibold whitespace-nowrap transition-colors md:text-base"
                            :class="route.path === localePath('/') ? 'border-brand text-brand' : 'border-transparent hover:text-brand'"
                        >
                            {{ $t('nav.home') }}
                        </NuxtLink>
                    </li>
                    <li v-for="category in menu" :key="category.id">
                        <NuxtLink
                            :to="category.url"
                            class="block border-b-[3px] px-3 py-3 text-sm font-semibold whitespace-nowrap transition-colors md:text-base"
                            :class="isActive(category.url) ? 'border-brand text-brand' : 'border-transparent hover:text-brand'"
                            :style="isActive(category.url) && category.color ? { borderColor: category.color, color: category.color } : undefined"
                        >
                            {{ category.name }}
                        </NuxtLink>
                    </li>
                    <li>
                        <NuxtLink
                            :to="localePath('/gallery')"
                            class="block border-b-[3px] px-3 py-3 text-sm font-semibold whitespace-nowrap transition-colors md:text-base"
                            :class="isActive(localePath('/gallery')) ? 'border-brand text-brand' : 'border-transparent hover:text-brand'"
                        >
                            {{ $t('nav.galleries') }}
                        </NuxtLink>
                    </li>
                </ul>
            </nav>
        </div>

        <MobileMenu v-model:open="menuOpen" :categories="menu" />
    </header>
</template>
