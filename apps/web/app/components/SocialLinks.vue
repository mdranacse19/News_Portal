<script setup lang="ts">
/**
 * The newsroom's social profiles from site settings (footer).
 */
const site = useSite();

const networks = ['facebook', 'x', 'youtube', 'instagram', 'linkedin'] as const;

const links = computed(() =>
    networks.flatMap((network) => {
        const url = site.value?.social[network];

        return url ? [{ network, url }] : [];
    }),
);
</script>

<template>
    <ul v-if="links.length" class="flex flex-wrap gap-2" data-test="social-links">
        <li v-for="link in links" :key="link.network">
            <a
                :href="link.url"
                target="_blank"
                rel="noopener me"
                class="flex h-9 w-9 items-center justify-center rounded-full bg-white/10 text-white transition hover:bg-brand"
                :aria-label="$t(`social.${link.network}`)"
            >
                <AppIcon :name="link.network" :size="18" />
            </a>
        </li>
    </ul>
</template>
