<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import Tab from 'primevue/tab';
import TabList from 'primevue/tablist';
import TabPanel from 'primevue/tabpanel';
import TabPanels from 'primevue/tabpanels';
import Tabs from 'primevue/tabs';
import { computed, ref, watch } from 'vue';

/**
 * One tab per content language (বাংলা / English). A red dot marks a tab
 * whose fields failed validation, and the first such tab is opened.
 */
const props = defineProps<{
    errors?: Record<string, string | undefined>;
    filled?: (locale: string) => boolean;
}>();

const page = usePage();
const locales = computed(() => page.props.content.locales);
const names = computed(() => page.props.content.localeNames);
const active = ref(page.props.content.defaultLocale);

function hasError(locale: string): boolean {
    return Object.entries(props.errors ?? {}).some(
        ([key, message]) =>
            !!message && key.startsWith(`translations.${locale}.`),
    );
}

watch(
    () => props.errors,
    () => {
        const failing = locales.value.find(hasError);

        if (failing && !hasError(active.value)) {
            active.value = failing;
        }
    },
    { deep: true },
);
</script>

<template>
    <Tabs v-model:value="active">
        <TabList>
            <Tab v-for="locale in locales" :key="locale" :value="locale">
                <span class="flex items-center gap-2">
                    {{ names[locale] ?? locale }}
                    <span
                        v-if="hasError(locale)"
                        class="size-2 rounded-full bg-red-500"
                        aria-label="Has errors"
                    />
                    <i
                        v-else-if="filled?.(locale)"
                        class="pi pi-check-circle text-xs text-emerald-600"
                        aria-label="Filled"
                    />
                </span>
            </Tab>
        </TabList>
        <TabPanels class="!px-0 !pb-0">
            <TabPanel v-for="locale in locales" :key="locale" :value="locale">
                <slot :locale="locale" />
            </TabPanel>
        </TabPanels>
    </Tabs>
</template>
