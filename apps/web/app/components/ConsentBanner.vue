<script setup lang="ts">
/**
 * Cookie consent prompt, shown until the reader decides (only when the
 * newsroom requires consent).
 */
const { pending, decide } = useConsent();
const privacy = useSitePage('privacy');
</script>

<template>
    <Transition
        enter-active-class="transition duration-300 ease-out-soft"
        enter-from-class="translate-y-full"
        leave-active-class="transition duration-200 ease-in"
        leave-to-class="translate-y-full"
    >
        <section
            v-if="pending"
            class="fixed inset-x-0 bottom-0 z-40 border-t border-rule bg-paper shadow-[0_-4px_24px_rgb(0_0_0/0.08)]"
            role="region"
            :aria-label="$t('consent.title')"
            data-test="consent-banner"
        >
            <div class="container-news flex flex-col gap-3 py-4 md:flex-row md:items-center md:justify-between">
                <p class="text-sm text-ink-soft md:max-w-3xl">
                    <strong class="text-ink">{{ $t('consent.title') }}.</strong>
                    {{ $t('consent.message') }}
                    <NuxtLink v-if="privacy" :to="privacy.url" class="font-semibold text-ink underline">
                        {{ $t('consent.privacy') }}
                    </NuxtLink>
                </p>
                <div class="flex shrink-0 gap-2">
                    <button
                        type="button"
                        class="border border-ink px-4 py-2 text-sm font-semibold hover:bg-wash"
                        data-test="consent-decline"
                        @click="decide('denied')"
                    >
                        {{ $t('consent.decline') }}
                    </button>
                    <button
                        type="button"
                        class="bg-brand px-4 py-2 text-sm font-semibold text-white hover:bg-brand-dark"
                        data-test="consent-accept"
                        @click="decide('granted')"
                    >
                        {{ $t('consent.accept') }}
                    </button>
                </div>
            </div>
        </section>
    </Transition>
</template>
