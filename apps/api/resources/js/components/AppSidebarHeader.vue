<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    ExternalLink,
    Inbox,
    Moon,
    Plus,
    Search,
    Siren,
    Sun,
} from '@lucide/vue';
import Dialog from 'primevue/dialog';
import InputText from 'primevue/inputtext';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import NotificationBell from '@/components/NotificationBell.vue';
import { SidebarTrigger } from '@/components/ui/sidebar';
import {
    useAdminNavigation,
    useCommandPalette,
} from '@/composables/useAdminNavigation';
import { useAppearance } from '@/composables/useAppearance';
import { hasPermission } from '@/lib/authorization';
import { toUrl } from '@/lib/utils';
import {
    create as createArticle,
    index as articlesIndex,
} from '@/routes/articles';
import { index as breakingNewsIndex } from '@/routes/breaking-news';
import { index as contactMessagesIndex } from '@/routes/contact-messages';
import type { BreadcrumbItem } from '@/types';

withDefaults(
    defineProps<{
        breadcrumbs?: BreadcrumbItem[];
    }>(),
    {
        breadcrumbs: () => [],
    },
);

const page = usePage();
const { resolvedAppearance, updateAppearance } = useAppearance();
const counts = computed(
    () =>
        page.props.navCounts ?? {
            review: 0,
            breaking: 0,
            unreadMessages: 0,
            notifications: 0,
        },
);

const canCreateArticle = computed(() => hasPermission('article_create'));
const canBreaking = computed(() => hasPermission('breaking_news_access'));
const canInbox = computed(() => hasPermission('contact_message_access'));

const { open: commandOpen, toggle: togglePalette } = useCommandPalette();
const { items: navItems } = useAdminNavigation();
const query = ref('');

type QuickCommand = {
    label: string;
    group: string;
    url: string;
};

const commands = computed<QuickCommand[]>(() => {
    const quick: QuickCommand[] = [];

    if (canCreateArticle.value) {
        quick.push({
            label: 'Create new story',
            group: 'Quick action',
            url: createArticle().url,
        });
    }

    if (hasPermission('article_access')) {
        quick.push({
            label: 'Articles waiting for review',
            group: 'Quick action',
            url: articlesIndex({ query: { status: 'review' } }).url,
        });
    }

    const all = [
        ...quick,
        ...navItems.value.map((item) => ({
            label: item.title,
            group: item.group,
            url: toUrl(item.href),
        })),
    ];

    const term = query.value.trim().toLowerCase();

    return all.filter(
        (item) =>
            !term ||
            item.label.toLowerCase().includes(term) ||
            item.group.toLowerCase().includes(term),
    );
});

function toggleTheme(): void {
    updateAppearance(resolvedAppearance.value === 'dark' ? 'light' : 'dark');
}

function go(url: string): void {
    commandOpen.value = false;
    query.value = '';
    router.visit(url);
}

function onKeydown(event: KeyboardEvent): void {
    if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
        event.preventDefault();
        togglePalette();
    }
}

onMounted(() => window.addEventListener('keydown', onKeydown));
onBeforeUnmount(() => window.removeEventListener('keydown', onKeydown));
</script>

<template>
    <header
        class="sticky top-0 z-20 flex h-14 shrink-0 items-center justify-between gap-3 border-b border-border/80 bg-card/85 px-4 backdrop-blur-sm transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12 md:px-6"
    >
        <div class="flex min-w-0 items-center gap-2">
            <SidebarTrigger class="-ml-1" />
            <template v-if="breadcrumbs && breadcrumbs.length > 0">
                <Breadcrumbs :breadcrumbs="breadcrumbs" />
            </template>
        </div>

        <div class="flex items-center gap-2">
            <button
                type="button"
                class="hidden h-8 w-56 items-center justify-between rounded-md border border-border bg-muted/60 px-2.5 text-xs text-muted-foreground transition hover:border-foreground/25 hover:text-foreground md:inline-flex"
                @click="commandOpen = true"
            >
                <span class="inline-flex items-center gap-2">
                    <Search class="size-3.5" />
                    <span>Jump to desk or tool…</span>
                </span>
                <kbd
                    class="rounded border border-border bg-card px-1.5 py-0.5 font-sans text-[10px] font-medium text-muted-foreground"
                    >Ctrl K</kbd
                >
            </button>

            <Link
                v-if="canBreaking && counts.breaking > 0"
                :href="breakingNewsIndex()"
                class="hidden items-center gap-1.5 rounded-full border border-live/25 bg-live/10 px-2.5 py-1 text-xs font-semibold text-live transition hover:bg-live/15 sm:inline-flex"
            >
                <Siren class="size-3.5" />
                <span>{{ counts.breaking }} Breaking</span>
            </Link>

            <Link
                v-if="canInbox && counts.unreadMessages > 0"
                :href="contactMessagesIndex()"
                class="inline-flex h-8 items-center gap-1.5 rounded-lg border border-border bg-card px-2.5 text-xs font-medium text-foreground transition hover:bg-muted"
                :aria-label="`${counts.unreadMessages} unread messages`"
            >
                <Inbox class="size-3.5 text-warning" />
                <span class="tabular-nums">{{ counts.unreadMessages }}</span>
            </Link>

            <NotificationBell />

            <a
                :href="page.props.content.frontendUrl"
                target="_blank"
                rel="noopener noreferrer"
                class="hidden h-8 items-center gap-1.5 rounded-lg border border-border bg-card px-2.5 text-xs font-medium text-muted-foreground transition hover:bg-muted hover:text-foreground lg:inline-flex"
            >
                <ExternalLink class="size-3.5" />
                <span>Live site</span>
            </a>

            <button
                type="button"
                class="inline-flex size-8 items-center justify-center rounded-lg border border-border bg-card text-muted-foreground transition hover:bg-muted hover:text-foreground"
                :aria-label="
                    resolvedAppearance === 'dark'
                        ? 'Switch to light theme'
                        : 'Switch to dark theme'
                "
                @click="toggleTheme"
            >
                <Sun v-if="resolvedAppearance === 'dark'" class="size-4" />
                <Moon v-else class="size-4" />
            </button>

            <Link
                v-if="canCreateArticle"
                :href="createArticle()"
                class="inline-flex h-8 items-center gap-1.5 rounded-md bg-primary px-3 text-xs font-semibold text-primary-foreground shadow-2xs transition hover:bg-primary/90 focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none"
            >
                <Plus class="size-3.5" />
                <span class="hidden sm:inline">Create story</span>
            </Link>
        </div>

        <Dialog
            v-model:visible="commandOpen"
            header="Jump to"
            modal
            :style="{ width: '32rem' }"
            :breakpoints="{ '640px': '95vw' }"
        >
            <div class="space-y-3">
                <InputText
                    v-model="query"
                    v-focus
                    placeholder="Type a destination or action (Articles, Breaking, Appearance…)"
                    class="w-full"
                    @keydown.enter.prevent="
                        commands[0] ? go(commands[0].url) : undefined
                    "
                />
                <ul
                    v-if="commands.length"
                    class="max-h-72 divide-y divide-border overflow-y-auto rounded-lg border border-border"
                >
                    <li v-for="cmd in commands" :key="cmd.url + cmd.label">
                        <button
                            type="button"
                            class="flex w-full items-center justify-between px-3.5 py-2.5 text-left text-sm transition hover:bg-muted"
                            @click="go(cmd.url)"
                        >
                            <span class="font-medium">{{ cmd.label }}</span>
                            <span
                                class="rounded bg-muted px-2 py-0.5 text-[11px] text-muted-foreground"
                                >{{ cmd.group }}</span
                            >
                        </button>
                    </li>
                </ul>
                <p
                    v-else
                    class="py-6 text-center text-sm text-muted-foreground"
                >
                    No matching newsroom tools found.
                </p>
            </div>
        </Dialog>
    </header>
</template>
