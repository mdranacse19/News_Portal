<script setup lang="ts">
import { newsroomTimeZone } from '@/lib/datetime';
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    ArrowUpRight,
    BarChart3,
    CalendarClock,
    CheckCircle2,
    Eye,
    FilePen,
    Flame,
    Hourglass,
    Inbox,
    Languages,
    LayoutTemplate,
    Newspaper,
    Palette,
    Plus,
    Send,
    Siren,
    Users,
} from '@lucide/vue';
import Tag from 'primevue/tag';
import type { Component } from 'vue';
import { computed, ref } from 'vue';
import GettingStarted from '@/components/GettingStarted.vue';
import type { SetupStep } from '@/components/GettingStarted.vue';
import SystemAlerts from '@/components/SystemAlerts.vue';
import type { SystemAlert } from '@/components/SystemAlerts.vue';
import { hasPermission } from '@/lib/authorization';
import { dashboard } from '@/routes';
import { index as appearanceIndex } from '@/routes/appearance';
import {
    create as createArticle,
    edit as editArticle,
    index as articlesIndex,
} from '@/routes/articles';
import { index as breakingNewsIndex } from '@/routes/breaking-news';
import { index as contactMessagesIndex } from '@/routes/contact-messages';
import { index as homepageIndex } from '@/routes/homepage';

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
    views_total?: number;
    bilingual_parity?: number;
};

type VelocityDay = {
    date: string;
    label: string;
    published: number;
    views: number;
};

type StorySummary = {
    id: number;
    title: string | null;
    category: string | null;
    view_count: number;
    can_update: boolean;
};

type QueueItem = {
    id: number;
    title: string | null;
    category: string | null;
    author: string | null;
    locales: string[];
    status: string;
    status_label: string;
    severity: string;
    publish_at: string | null;
    can_update: boolean;
};

type BreakingPreviewItem = {
    id: number;
    title: string;
    severity: string;
    is_standalone: boolean;
    expires_at: string | null;
};

const props = withDefaults(
    defineProps<{
        stats: {
            users: number | null;
            categories?: number | null;
            unread_messages?: number | null;
            articles: ArticleStats | null;
        };
        velocity?: VelocityDay[];
        topStories?: StorySummary[];
        workflowQueue?: QueueItem[];
        breakingDesk?: {
            enabled: boolean;
            can_manage: boolean;
            items: BreakingPreviewItem[];
        };
        systemAlerts?: SystemAlert[];
        setup?: SetupStep[];
        recent: {
            id: number;
            title: string | null;
            category?: string | null;
            locales?: string[];
            view_count?: number;
            status: string;
            status_label: string;
            severity: string;
            updated_at: string | null;
            can_update: boolean;
        }[];
    }>(),
    {
        velocity: () => [],
        topStories: () => [],
        workflowQueue: () => [],
        breakingDesk: () => ({ enabled: true, can_manage: false, items: [] }),
        systemAlerts: () => [],
        setup: () => [],
    },
);

const page = usePage();
const chartMetric = ref<'views' | 'published'>('views');

const dateFormat = new Intl.DateTimeFormat(undefined, {
    timeZone: newsroomTimeZone(),
    dateStyle: 'medium',
    timeStyle: 'short',
});

type KpiCard = {
    key: string;
    label: string;
    value: number;
    subtext: string;
    icon: Component;
    tone: 'brand' | 'amber' | 'blue' | 'emerald' | 'slate';
    href?: string;
};

const kpiCards = computed<KpiCard[]>(() => {
    const list: KpiCard[] = [];
    const a = props.stats.articles;

    if (a) {
        list.push(
            {
                key: 'published_today',
                label: 'Published today',
                value: a.published_today,
                subtext: `${a.published.toLocaleString()} total live stories`,
                icon: Send,
                tone: 'emerald',
                href: articlesIndex({ query: { status: 'published' } }).url,
            },
            {
                key: 'review',
                label: 'Waiting for review',
                value: a.review,
                subtext:
                    a.review > 0
                        ? 'Requires desk sign-off'
                        : 'Editorial queue clear',
                icon: Hourglass,
                tone: a.review > 0 ? 'amber' : 'slate',
                href: articlesIndex({ query: { status: 'review' } }).url,
            },
            {
                key: 'breaking',
                label: 'Breaking now',
                value: a.breaking,
                subtext: props.breakingDesk.enabled
                    ? 'Active on public ticker'
                    : 'Ticker paused in studio',
                icon: Siren,
                tone: a.breaking > 0 ? 'brand' : 'slate',
                href: hasPermission('breaking_news_access')
                    ? breakingNewsIndex().url
                    : articlesIndex({ query: { flag: 'breaking' } }).url,
            },
            {
                key: 'views',
                label: 'Total readership',
                value: a.views_total ?? 0,
                subtext: `${a.bilingual_parity ?? 100}% of live stories are in every language`,
                icon: Eye,
                tone: 'blue',
            },
            {
                key: 'scheduled',
                label: 'Scheduled queue',
                value: a.scheduled,
                subtext: 'Queued for auto-release',
                icon: CalendarClock,
                tone: 'blue',
                href: articlesIndex({ query: { status: 'scheduled' } }).url,
            },
            {
                key: 'draft',
                label: 'Work-in-progress drafts',
                value: a.draft,
                subtext: 'Unpublished newsroom drafts',
                icon: FilePen,
                tone: 'slate',
                href: articlesIndex({ query: { status: 'draft' } }).url,
            },
            {
                key: 'published',
                label: 'Live archive',
                value: a.published,
                subtext: 'Indexed public articles',
                icon: Newspaper,
                tone: 'emerald',
                href: articlesIndex({ query: { status: 'published' } }).url,
            },
        );
    }

    if (props.stats.users !== null) {
        list.push({
            key: 'users',
            label: 'Staff accounts',
            value: props.stats.users,
            subtext: 'Active newsroom & ops team',
            icon: Users,
            tone: 'slate',
        });
    }

    return list;
});

const maxChartValue = computed(() => {
    const values = props.velocity.map((day) => day[chartMetric.value]);

    return Math.max(1, ...values);
});

function barHeightPercent(day: VelocityDay): number {
    const val = day[chartMetric.value];

    if (val <= 0) {
        return 6;
    }

    return Math.max(12, Math.round((val / maxChartValue.value) * 100));
}

function toneClasses(tone: KpiCard['tone']): string {
    switch (tone) {
        case 'brand':
            return 'bg-primary/10 text-primary';
        case 'amber':
            return 'bg-warning-soft text-warning';
        case 'blue':
            return 'bg-info-soft text-info';
        case 'emerald':
            return 'bg-success-soft text-success';
        default:
            return 'bg-muted text-muted-foreground';
    }
}

function formatExpiry(iso: string | null): string {
    if (!iso) {
        return 'Manual off';
    }

    const diffMs = new Date(iso).getTime() - Date.now();

    if (diffMs <= 0) {
        return 'Expired';
    }

    const mins = Math.round(diffMs / 60000);

    if (mins < 60) {
        return `${mins}m left`;
    }

    const hrs = Math.floor(mins / 60);
    const rem = mins % 60;

    return rem > 0 ? `${hrs}h ${rem}m left` : `${hrs}h left`;
}
</script>

<template>
    <Head title="Dashboard" />

    <div class="admin-page">
        <SystemAlerts :alerts="systemAlerts" />
        <GettingStarted :steps="setup" />

        <section
            class="admin-panel relative overflow-hidden border-border/90 bg-card"
        >
            <div
                class="flex flex-col justify-between gap-4 p-5 lg:flex-row lg:items-center"
            >
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full bg-primary/10 px-2.5 py-0.5 text-[11px] font-semibold text-primary"
                        >
                            <CheckCircle2 class="size-3" />
                            <span>{{
                                page.props.auth.roles.join(' · ') ||
                                'Newsroom Staff'
                            }}</span>
                        </span>
                        <span
                            v-if="
                                stats.articles?.bilingual_parity !== undefined
                            "
                            class="inline-flex items-center gap-1 rounded-full bg-muted px-2.5 py-0.5 text-[11px] font-medium text-muted-foreground"
                        >
                            <Languages class="size-3" />
                            <span
                                >{{ stats.articles.bilingual_parity }}% fully
                                translated</span
                            >
                        </span>
                    </div>
                    <h1 class="page-header__title">
                        Welcome back, {{ page.props.auth.user.name }}
                    </h1>
                    <p class="text-sm text-muted-foreground">
                        Your newsroom at a glance: what's live, what's waiting
                        for review, and what readers are reading.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <Link
                        v-if="hasPermission('article_create')"
                        :href="createArticle()"
                        class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-primary px-3.5 text-xs font-semibold text-white shadow-2xs transition hover:bg-primary/90"
                    >
                        <Plus class="size-4" />
                        <span>Write story</span>
                    </Link>
                    <Link
                        v-if="hasPermission('breaking_news_access')"
                        :href="breakingNewsIndex()"
                        class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-border bg-background px-3 text-xs font-semibold text-foreground transition hover:bg-muted"
                    >
                        <Siren class="size-3.5 text-primary" />
                        <span>Breaking Desk</span>
                    </Link>
                    <Link
                        v-if="hasPermission('homepage_section_access')"
                        :href="homepageIndex()"
                        class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-border bg-background px-3 text-xs font-semibold text-foreground transition hover:bg-muted"
                    >
                        <LayoutTemplate
                            class="size-3.5 text-muted-foreground"
                        />
                        <span>Homepage</span>
                    </Link>
                    <Link
                        v-if="hasPermission('appearance_access')"
                        :href="appearanceIndex()"
                        class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-border bg-background px-3 text-xs font-semibold text-foreground transition hover:bg-muted"
                    >
                        <Palette class="size-3.5 text-muted-foreground" />
                        <span>Appearance</span>
                    </Link>
                </div>
            </div>
        </section>

        <div class="grid auto-rows-min gap-3.5 sm:grid-cols-2 lg:grid-cols-4">
            <component
                :is="card.href ? Link : 'div'"
                v-for="card in kpiCards"
                :key="card.key"
                :href="card.href"
                class="admin-panel group block transition hover:border-primary/45"
            >
                <div class="flex flex-col justify-between gap-3 p-4">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-medium text-muted-foreground">
                            {{ card.label }}
                        </span>
                        <span
                            class="inline-flex size-8 shrink-0 items-center justify-center rounded-lg"
                            :class="toneClasses(card.tone)"
                        >
                            <component :is="card.icon" class="size-4" />
                        </span>
                    </div>
                    <div>
                        <p
                            class="text-2xl font-semibold tracking-tight tabular-nums"
                            :data-test="`stat-${card.key}`"
                        >
                            {{ card.value.toLocaleString() }}
                        </p>
                        <p
                            class="mt-0.5 flex items-center justify-between text-[11px] text-muted-foreground"
                        >
                            <span class="truncate">{{ card.subtext }}</span>
                            <ArrowUpRight
                                v-if="card.href"
                                class="size-3.5 shrink-0 opacity-0 transition group-hover:opacity-100"
                            />
                        </p>
                    </div>
                </div>
            </component>
        </div>

        <div
            v-if="stats.articles"
            class="grid items-start gap-5 lg:grid-cols-[1.6fr_1fr]"
        >
            <div class="flex flex-col gap-5">
                <section v-if="velocity.length" class="admin-panel">
                    <header class="admin-panel__head admin-panel__head--split">
                        <div class="flex items-center gap-2.5">
                            <span class="admin-panel__badge">
                                <BarChart3 class="size-4" />
                            </span>
                            <div>
                                <h2>7-day newsroom performance</h2>
                                <p>
                                    Readership and story output over the past
                                    week.
                                </p>
                            </div>
                        </div>
                        <div
                            class="inline-flex rounded-lg border border-border bg-muted/60 p-0.5 text-xs"
                        >
                            <button
                                type="button"
                                class="rounded-md px-2.5 py-1 font-medium transition"
                                :class="
                                    chartMetric === 'views'
                                        ? 'bg-card text-foreground shadow-2xs'
                                        : 'text-muted-foreground hover:text-foreground'
                                "
                                @click="chartMetric = 'views'"
                            >
                                Views
                            </button>
                            <button
                                type="button"
                                class="rounded-md px-2.5 py-1 font-medium transition"
                                :class="
                                    chartMetric === 'published'
                                        ? 'bg-card text-foreground shadow-2xs'
                                        : 'text-muted-foreground hover:text-foreground'
                                "
                                @click="chartMetric = 'published'"
                            >
                                Published
                            </button>
                        </div>
                    </header>

                    <div class="admin-panel__body">
                        <div
                            class="grid h-40 grid-cols-7 items-end gap-3 border-b border-border/80 pt-4 pb-2"
                        >
                            <div
                                v-for="day in velocity"
                                :key="day.date"
                                class="flex h-full flex-col items-center justify-end gap-1.5"
                            >
                                <span
                                    class="text-[11px] font-medium text-muted-foreground tabular-nums"
                                >
                                    {{ day[chartMetric].toLocaleString() }}
                                </span>
                                <div
                                    class="w-full max-w-9 rounded-t-md bg-primary/85 transition-all duration-300"
                                    :style="{
                                        height: `${barHeightPercent(day)}%`,
                                    }"
                                />
                            </div>
                        </div>
                        <div class="mt-2 grid grid-cols-7 gap-3 text-center">
                            <span
                                v-for="day in velocity"
                                :key="day.date + '-lbl'"
                                class="text-xs font-medium text-muted-foreground"
                            >
                                {{ day.label }}
                            </span>
                        </div>
                    </div>
                </section>

                <section v-if="workflowQueue.length" class="admin-panel">
                    <header class="admin-panel__head admin-panel__head--split">
                        <div>
                            <h2>Waiting for review or scheduled</h2>
                            <p>
                                Stories awaiting review sign-off or scheduled
                                release.
                            </p>
                        </div>
                        <Link
                            :href="
                                articlesIndex({ query: { status: 'review' } })
                            "
                            class="text-xs font-semibold text-primary hover:underline"
                        >
                            Open review queue
                        </Link>
                    </header>
                    <ul class="divide-y divide-border/80">
                        <li
                            v-for="item in workflowQueue"
                            :key="item.id"
                            class="flex items-center justify-between gap-3 px-5 py-3"
                        >
                            <div class="min-w-0">
                                <component
                                    :is="item.can_update ? Link : 'span'"
                                    :href="
                                        item.can_update
                                            ? editArticle(item.id).url
                                            : undefined
                                    "
                                    class="block truncate text-sm font-medium hover:text-primary"
                                >
                                    {{ item.title ?? 'Untitled draft' }}
                                </component>
                                <div
                                    class="mt-0.5 flex flex-wrap items-center gap-1.5 text-xs text-muted-foreground"
                                >
                                    <span v-if="item.category">{{
                                        item.category
                                    }}</span>
                                    <span v-if="item.author"
                                        >· {{ item.author }}</span
                                    >
                                    <span
                                        v-if="item.publish_at"
                                        class="text-info"
                                    >
                                        · Releases
                                        {{
                                            dateFormat.format(
                                                new Date(item.publish_at),
                                            )
                                        }}
                                    </span>
                                    <span
                                        v-for="loc in item.locales"
                                        :key="loc"
                                        class="py-0.2 rounded bg-muted px-1.5 text-[10px] font-semibold uppercase"
                                    >
                                        {{ loc }}
                                    </span>
                                </div>
                            </div>
                            <Tag
                                :value="item.status_label"
                                :severity="item.severity"
                            />
                        </li>
                    </ul>
                </section>

                <section v-if="recent.length" class="admin-panel">
                    <header class="admin-panel__head admin-panel__head--split">
                        <div>
                            <h2>Recently edited</h2>
                            <p>The latest changes across the newsroom.</p>
                        </div>
                        <Link
                            :href="articlesIndex()"
                            class="text-xs font-semibold text-primary hover:underline"
                            >All articles</Link
                        >
                    </header>
                    <ul class="divide-y divide-border/80">
                        <li
                            v-for="item in recent"
                            :key="item.id"
                            class="flex items-center justify-between gap-3 px-5 py-3"
                        >
                            <div class="min-w-0">
                                <component
                                    :is="item.can_update ? Link : 'span'"
                                    :href="
                                        item.can_update
                                            ? editArticle(item.id).url
                                            : undefined
                                    "
                                    class="block truncate text-sm font-medium hover:text-primary"
                                >
                                    {{ item.title ?? 'Untitled' }}
                                </component>
                                <div
                                    class="mt-0.5 flex flex-wrap items-center gap-1.5 text-xs text-muted-foreground"
                                >
                                    <span v-if="item.category"
                                        >{{ item.category }} ·</span
                                    >
                                    <span>
                                        {{
                                            item.updated_at
                                                ? dateFormat.format(
                                                      new Date(item.updated_at),
                                                  )
                                                : ''
                                        }}
                                    </span>
                                </div>
                            </div>
                            <Tag
                                :value="item.status_label"
                                :severity="item.severity"
                            />
                        </li>
                    </ul>
                </section>
            </div>

            <div class="flex flex-col gap-5">
                <section class="admin-panel">
                    <header class="admin-panel__head admin-panel__head--split">
                        <div class="flex items-center gap-2.5">
                            <span class="admin-panel__badge">
                                <Siren class="size-4" />
                            </span>
                            <div>
                                <h2>Live breaking desk</h2>
                                <p>
                                    {{
                                        breakingDesk.enabled
                                            ? 'Active ticker items on public site.'
                                            : 'Public ticker is currently paused.'
                                    }}
                                </p>
                            </div>
                        </div>
                        <Link
                            v-if="hasPermission('breaking_news_access')"
                            :href="breakingNewsIndex()"
                            class="text-xs font-semibold text-primary hover:underline"
                        >
                            Manage
                        </Link>
                    </header>

                    <div class="admin-panel__body space-y-2.5">
                        <template v-if="breakingDesk.items.length">
                            <div
                                v-for="alert in breakingDesk.items"
                                :key="alert.id"
                                class="rounded-lg border border-border bg-muted/35 p-3"
                            >
                                <div
                                    class="mb-1 flex items-center justify-between gap-2 text-[11px]"
                                >
                                    <span
                                        class="inline-flex items-center gap-1.5 font-semibold text-primary uppercase"
                                    >
                                        <span
                                            class="size-1.5 rounded-full bg-live"
                                        />
                                        {{ alert.severity }}
                                        <span
                                            v-if="alert.is_standalone"
                                            class="rounded bg-primary/10 px-1.5 py-0.5 text-[10px] normal-case"
                                            >Flash</span
                                        >
                                    </span>
                                    <span class="text-muted-foreground">{{
                                        formatExpiry(alert.expires_at)
                                    }}</span>
                                </div>
                                <p class="text-sm leading-snug font-medium">
                                    {{ alert.title }}
                                </p>
                            </div>
                        </template>
                        <div
                            v-else
                            class="rounded-lg border border-dashed border-border p-4 text-center"
                        >
                            <p class="text-xs text-muted-foreground">
                                No active breaking news alerts right now. The
                                red ticker stays hidden on the public site until
                                an alert is published.
                            </p>
                            <Link
                                v-if="hasPermission('breaking_news_access')"
                                :href="breakingNewsIndex()"
                                class="mt-2 inline-flex items-center gap-1 text-xs font-semibold text-primary hover:underline"
                            >
                                <Plus class="size-3.5" />
                                <span>Publish flash alert</span>
                            </Link>
                        </div>
                    </div>
                </section>

                <section v-if="topStories.length" class="admin-panel">
                    <header class="admin-panel__head">
                        <span class="admin-panel__badge">
                            <Flame class="size-4" />
                        </span>
                        <div>
                            <h2>Top performing stories</h2>
                            <p>Highest total reader views.</p>
                        </div>
                    </header>
                    <ol class="divide-y divide-border/80">
                        <li
                            v-for="(story, idx) in topStories"
                            :key="story.id"
                            class="flex items-center justify-between gap-3 px-5 py-3"
                        >
                            <div class="flex min-w-0 items-start gap-3">
                                <span
                                    class="mt-0.5 text-sm font-bold text-muted-foreground/70 tabular-nums"
                                >
                                    {{ idx + 1 }}
                                </span>
                                <div class="min-w-0">
                                    <component
                                        :is="story.can_update ? Link : 'span'"
                                        :href="
                                            story.can_update
                                                ? editArticle(story.id).url
                                                : undefined
                                        "
                                        class="block truncate text-sm font-medium hover:text-primary"
                                    >
                                        {{ story.title ?? 'Untitled' }}
                                    </component>
                                    <span
                                        v-if="story.category"
                                        class="text-xs text-muted-foreground"
                                        >{{ story.category }}</span
                                    >
                                </div>
                            </div>
                            <span
                                class="shrink-0 rounded-md bg-muted px-2 py-0.5 text-xs font-semibold tabular-nums"
                            >
                                {{ story.view_count.toLocaleString() }}
                            </span>
                        </li>
                    </ol>
                </section>

                <section
                    v-if="
                        stats.unread_messages !== null &&
                        stats.unread_messages !== undefined
                    "
                    class="admin-panel"
                >
                    <div
                        class="flex items-center justify-between gap-3 px-5 py-4"
                    >
                        <div class="flex items-center gap-3">
                            <span class="admin-panel__badge">
                                <Inbox class="size-4" />
                            </span>
                            <div>
                                <p class="text-sm font-semibold">
                                    Reader tips &amp; contact inbox
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    {{ stats.unread_messages }} unread
                                    {{
                                        stats.unread_messages === 1
                                            ? 'message'
                                            : 'messages'
                                    }}
                                    awaiting moderation
                                </p>
                            </div>
                        </div>
                        <Link
                            :href="contactMessagesIndex()"
                            class="rounded-lg border border-border px-3 py-1.5 text-xs font-semibold transition hover:bg-muted"
                        >
                            Open inbox
                        </Link>
                    </div>
                </section>
            </div>
        </div>
    </div>
</template>
