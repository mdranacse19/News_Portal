<script setup lang="ts">
import type { CategoryNode } from '~/types/api';

/**
 * Off-canvas navigation for small screens (native <dialog>: focus trap,
 * Escape to close, inert page behind it).
 */
defineProps<{
    categories: CategoryNode[];
}>();

const open = defineModel<boolean>('open', { default: false });
const dialog = ref<HTMLDialogElement | null>(null);
const localePath = useLocalePath();
const { locale, t } = useI18n();
const site = useSite();

const siteName = computed(() => site.value?.appearance?.theme.site_name?.[locale.value] || t('site.name'));
const headerLinks = computed(() =>
    (site.value?.appearance?.navigation.header_links ?? []).filter(
        (link) => link.url && (link.label[locale.value] || link.label.bn || link.label.en),
    ),
);

watch(open, (value) => {
    if (!dialog.value) {
        return;
    }

    if (value && !dialog.value.open) {
        dialog.value.showModal();
    } else if (!value && dialog.value.open) {
        dialog.value.close();
    }
});

function onBackdrop(event: MouseEvent) {
    if (event.target === dialog.value) {
        open.value = false;
    }
}

function linkLabel(label: Record<string, string | null>): string {
    return label[locale.value] || label.bn || label.en || '';
}

function isExternalUrl(url: string): boolean {
    return /^https?:\/\//.test(url);
}
</script>

<template>
    <dialog
        ref="dialog"
        class="m-0 h-dvh max-h-none w-[min(22rem,88vw)] max-w-none bg-paper p-0 text-ink backdrop:bg-black/50"
        :aria-label="$t('nav.menu')"
        data-test="mobile-menu"
        @close="open = false"
        @click="onBackdrop"
    >
        <div class="flex h-full flex-col">
            <div class="flex items-center justify-between border-b border-rule px-4 py-3">
                <span class="headline text-lg">{{ siteName }}</span>
                <button
                    type="button"
                    class="flex h-10 w-10 items-center justify-center hover:text-brand"
                    :aria-label="$t('nav.closeMenu')"
                    @click="open = false"
                >
                    <AppIcon name="close" :size="22" />
                </button>
            </div>

            <nav :aria-label="$t('nav.sections')" class="flex-1 overflow-y-auto px-4 py-2">
                <ul class="divide-y divide-rule">
                    <li>
                        <NuxtLink :to="localePath('/')" class="block py-3 font-semibold hover:text-brand">
                            {{ $t('nav.home') }}
                        </NuxtLink>
                    </li>
                    <li v-for="category in categories" :key="category.id">
                        <NuxtLink :to="category.url" class="block py-3 font-semibold hover:text-brand">
                            {{ category.name }}
                        </NuxtLink>
                        <ul v-if="category.children.length" class="pb-2 pl-4">
                            <li v-for="child in category.children" :key="child.id">
                                <NuxtLink :to="child.url" class="block py-1.5 text-sm text-ink-soft hover:text-brand">
                                    {{ child.name }}
                                </NuxtLink>
                            </li>
                        </ul>
                    </li>
                    <li>
                        <NuxtLink :to="localePath('/gallery')" class="block py-3 font-semibold hover:text-brand">
                            {{ $t('nav.galleries') }}
                        </NuxtLink>
                    </li>
                    <li>
                        <NuxtLink :to="localePath('/contact')" class="block py-3 font-semibold hover:text-brand">
                            {{ $t('nav.contact') }}
                        </NuxtLink>
                    </li>
                    <li v-for="(item, idx) in headerLinks" :key="`custom-${idx}`">
                        <a
                            v-if="isExternalUrl(item.url)"
                            :href="item.url"
                            :target="item.new_tab ? '_blank' : undefined"
                            :rel="item.new_tab ? 'noopener noreferrer' : undefined"
                            class="block py-3 font-semibold hover:text-brand"
                        >
                            {{ linkLabel(item.label) }}
                        </a>
                        <NuxtLink v-else :to="localePath(item.url)" class="block py-3 font-semibold hover:text-brand">
                            {{ linkLabel(item.label) }}
                        </NuxtLink>
                    </li>
                </ul>
            </nav>

            <div class="border-t border-rule px-4 py-4">
                <LocaleSwitcher />
            </div>
        </div>
    </dialog>
</template>
