<script setup lang="ts">
/**
 * Masthead plus a sticky section bar. The bar slides away while reading down
 * the page and returns as soon as the reader scrolls up.
 */
const localePath = useLocalePath();
const { menu } = useCategories();
const route = useRoute();

const hidden = ref(false);
const elevated = ref(false);
const menuOpen = ref(false);

let lastY = 0;
let ticking = false;

function onScroll() {
    if (ticking) {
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
</script>

<template>
    <header>
        <div class="border-b border-rule bg-paper">
            <div class="container-news flex h-16 items-center justify-between gap-4 md:h-20">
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

                <NuxtLink :to="localePath('/')" class="flex items-center gap-3" data-test="masthead">
                    <span
                        class="flex h-9 w-9 items-center justify-center bg-brand text-lg font-bold text-white md:h-11 md:w-11 md:text-xl"
                        aria-hidden="true"
                    >
                        N
                    </span>
                    <span class="flex flex-col leading-none">
                        <span class="headline text-xl text-ink md:text-[1.75rem]">{{ $t('site.name') }}</span>
                        <span class="mt-1 hidden text-xs text-muted md:block">{{ $t('site.tagline') }}</span>
                    </span>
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
            class="sticky top-0 z-40 border-b border-rule bg-paper transition-[transform,box-shadow] duration-300 ease-out-soft"
            :class="{ '-translate-y-full': hidden, 'shadow-sm': elevated && !hidden }"
        >
            <nav :aria-label="$t('nav.main')" class="container-news">
                <ul class="scrollbar-none -mx-1 flex overflow-x-auto" data-test="category-nav">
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
