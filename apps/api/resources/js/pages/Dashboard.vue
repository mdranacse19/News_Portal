<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    CalendarClock,
    FilePen,
    Hourglass,
    Newspaper,
    Send,
    Siren,
    Users,
} from '@lucide/vue';
import Tag from 'primevue/tag';
import type { Component } from 'vue';
import { computed } from 'vue';
import { dashboard } from '@/routes';
import { edit as editArticle, index as articlesIndex } from '@/routes/articles';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: dashboard(),
            },
        ],
    },
});

type ArticleStats = {
    published_today: number;
    published: number;
    review: number;
    scheduled: number;
    draft: number;
    breaking: number;
};

const props = defineProps<{
    stats: { users: number | null; articles: ArticleStats | null };
    recent: {
        id: number;
        title: string | null;
        status: string;
        status_label: string;
        severity: string;
        updated_at: string | null;
        can_update: boolean;
    }[];
}>();

const page = usePage();
const dateFormat = new Intl.DateTimeFormat(undefined, {
    dateStyle: 'medium',
    timeStyle: 'short',
});

type Card = {
    key: string;
    label: string;
    value: number;
    icon: Component;
    status?: string;
};

const cards = computed<Card[]>(() => {
    const list: Card[] = [];
    const a = props.stats.articles;

    if (a) {
        list.push(
            {
                key: 'published_today',
                label: 'Published today',
                value: a.published_today,
                icon: Send,
            },
            {
                key: 'review',
                label: 'Waiting for review',
                value: a.review,
                icon: Hourglass,
                status: 'review',
            },
            {
                key: 'scheduled',
                label: 'Scheduled',
                value: a.scheduled,
                icon: CalendarClock,
                status: 'scheduled',
            },
            {
                key: 'draft',
                label: 'Drafts',
                value: a.draft,
                icon: FilePen,
                status: 'draft',
            },
            {
                key: 'published',
                label: 'Live articles',
                value: a.published,
                icon: Newspaper,
                status: 'published',
            },
            {
                key: 'breaking',
                label: 'Breaking now',
                value: a.breaking,
                icon: Siren,
            },
        );
    }

    if (props.stats.users !== null) {
        list.push({
            key: 'users',
            label: 'Staff accounts',
            value: props.stats.users,
            icon: Users,
        });
    }

    return list;
});
</script>

<template>
    <Head title="Dashboard" />

    <div class="flex h-full flex-1 flex-col gap-4 p-4 md:p-6">
        <div>
            <h1 class="text-xl font-semibold tracking-tight">
                Welcome back, {{ page.props.auth.user.name }}
            </h1>
            <p class="text-sm text-muted-foreground">
                {{ page.props.auth.roles.join(', ') || 'No role assigned' }}
            </p>
        </div>

        <div class="grid auto-rows-min gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <component
                :is="card.status ? Link : 'div'"
                v-for="card in cards"
                :key="card.key"
                :href="
                    card.status
                        ? articlesIndex({ query: { status: card.status } }).url
                        : undefined
                "
                class="admin-panel block transition hover:border-[#b80000]/40"
            >
                <div class="admin-panel__body flex items-center gap-4">
                    <span class="admin-panel__badge"
                        ><component :is="card.icon" class="size-4"
                    /></span>
                    <div>
                        <p class="text-xs text-muted-foreground">
                            {{ card.label }}
                        </p>
                        <p
                            class="text-2xl font-semibold tabular-nums"
                            :data-test="`stat-${card.key}`"
                        >
                            {{ card.value.toLocaleString() }}
                        </p>
                    </div>
                </div>
            </component>
        </div>

        <section v-if="recent.length" class="admin-panel">
            <header class="admin-panel__head admin-panel__head--split">
                <div>
                    <h3>Recently edited</h3>
                    <p>The latest changes across the newsroom.</p>
                </div>
                <Link
                    :href="articlesIndex()"
                    class="text-xs font-medium text-[#b80000] hover:underline"
                    >All articles</Link
                >
            </header>
            <ul class="divide-y divide-border">
                <li
                    v-for="item in recent"
                    :key="item.id"
                    class="flex items-center justify-between gap-3 px-4 py-2.5"
                >
                    <div class="min-w-0">
                        <component
                            :is="item.can_update ? Link : 'span'"
                            :href="
                                item.can_update
                                    ? editArticle(item.id).url
                                    : undefined
                            "
                            class="block truncate text-sm font-medium hover:text-[#b80000]"
                        >
                            {{ item.title ?? 'Untitled' }}
                        </component>
                        <span class="text-xs text-muted-foreground">
                            {{
                                item.updated_at
                                    ? dateFormat.format(
                                          new Date(item.updated_at),
                                      )
                                    : ''
                            }}
                        </span>
                    </div>
                    <Tag :value="item.status_label" :severity="item.severity" />
                </li>
            </ul>
        </section>
    </div>
</template>
