<script setup lang="ts">
const localePath = useLocalePath();
const { menu } = useCategories();
const format = useFormat();
const now = useNow();
const site = useSite();

const hasSocial = computed(() => {
    const social = site.value?.social;

    return !!social && !!(social.facebook || social.x || social.youtube || social.instagram || social.linkedin);
});

const year = computed(() => format.number(new Date(now.value).getFullYear(), { useGrouping: false }));
</script>

<template>
    <footer class="mt-16 bg-night text-white/75">
        <div class="container-news grid gap-10 py-12 md:grid-cols-[1.2fr_2fr]">
            <div>
                <NuxtLink :to="localePath('/')" class="flex items-center gap-3 text-white">
                    <span class="flex h-10 w-10 items-center justify-center bg-brand text-xl font-bold" aria-hidden="true">
                        N
                    </span>
                    <span class="headline text-2xl">{{ $t('site.name') }}</span>
                </NuxtLink>
                <p class="mt-3 max-w-xs text-sm">{{ $t('site.tagline') }}</p>
                <div v-if="site?.contact.email || site?.contact.phone || site?.contact.chat_url" class="mt-4 space-y-1 text-sm">
                    <a v-if="site.contact.email" :href="`mailto:${site.contact.email}`" class="block hover:text-white">
                        {{ site.contact.email }}
                    </a>
                    <a v-if="site.contact.phone" :href="`tel:${site.contact.phone.replace(/\s+/g, '')}`" class="block hover:text-white">
                        {{ site.contact.phone }}
                    </a>
                    <a
                        v-if="site.contact.chat_url"
                        :href="site.contact.chat_url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="block hover:text-white"
                    >
                        {{ $t('contact.chat') }}
                    </a>
                </div>
                <div v-if="hasSocial" class="mt-6">
                    <h2 class="mb-3 text-sm font-semibold tracking-wide text-white uppercase">{{ $t('footer.follow') }}</h2>
                    <SocialLinks />
                </div>
                <LocaleSwitcher tone="dark" class="mt-6" />
            </div>

            <div class="grid gap-8 sm:grid-cols-[2fr_1fr]">
                <nav :aria-label="$t('footer.sections')">
                    <h2 class="mb-3 text-sm font-semibold tracking-wide text-white uppercase">
                        {{ $t('footer.sections') }}
                    </h2>
                    <ul class="grid grid-cols-2 gap-x-6 gap-y-2 text-sm">
                        <li v-for="category in menu" :key="category.id">
                            <NuxtLink :to="category.url" class="hover:text-white hover:underline">
                                {{ category.name }}
                            </NuxtLink>
                        </li>
                    </ul>
                </nav>
                <nav :aria-label="$t('footer.more')">
                    <h2 class="mb-3 text-sm font-semibold tracking-wide text-white uppercase">
                        {{ $t('footer.more') }}
                    </h2>
                    <ul class="space-y-2 text-sm">
                        <li>
                            <NuxtLink :to="localePath('/gallery')" class="hover:text-white hover:underline">
                                {{ $t('nav.galleries') }}
                            </NuxtLink>
                        </li>
                        <li>
                            <NuxtLink :to="localePath('/search')" class="hover:text-white hover:underline">
                                {{ $t('nav.search') }}
                            </NuxtLink>
                        </li>
                        <li>
                            <NuxtLink :to="localePath('/contact')" class="hover:text-white hover:underline">
                                {{ $t('nav.contact') }}
                            </NuxtLink>
                        </li>
                    </ul>
                </nav>
            </div>
        </div>
        <div class="border-t border-white/10">
            <p class="container-news py-5 text-xs">
                © {{ year }} {{ $t('site.name') }} · {{ $t('footer.rights') }}
            </p>
        </div>
    </footer>
</template>
