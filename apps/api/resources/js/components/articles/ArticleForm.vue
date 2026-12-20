<script setup lang="ts">
import { Link, router, useForm, usePage } from '@inertiajs/vue3';
import AutoComplete from 'primevue/autocomplete';
import type { AutoCompleteCompleteEvent } from 'primevue/autocomplete';
import Button from 'primevue/button';
import DatePicker from 'primevue/datepicker';
import InputText from 'primevue/inputtext';
import Message from 'primevue/message';
import Select from 'primevue/select';
import Tag from 'primevue/tag';
import Textarea from 'primevue/textarea';
import ToggleSwitch from 'primevue/toggleswitch';
import { useConfirm } from 'primevue/useconfirm';
import { computed, ref } from 'vue';
import AiAssistant from '@/components/articles/AiAssistant.vue';
import FormField from '@/components/content/FormField.vue';
import LocaleTabs from '@/components/content/LocaleTabs.vue';
import RichEditor from '@/components/content/RichEditor.vue';
import MediaField from '@/components/media/MediaField.vue';
import { useContentLanguages } from '@/composables/useContentLanguages';
import { useFormGuard } from '@/composables/useUnsavedChanges';
import { errorMessage, getJson } from '@/lib/http';
import {
    formatDateTime,
    fromPickerDate,
    newsroomTimeZoneLabel,
    toPickerDate,
} from '@/lib/datetime';
import { clone } from '@/lib/utils';
import { destroy, index as articlesIndex, preview } from '@/routes/articles';
import { restore as restoreRevision } from '@/routes/articles/revisions';
import { search as searchTags } from '@/routes/tags';
import type {
    AiStoryFields,
    ArticleStatus,
    MediaItem,
    Option,
    StatusOption,
    Translations,
} from '@/types/content';
import SlugChangeNote from '@/components/content/SlugChangeNote.vue';

export type ArticleFields =
    | 'title'
    | 'slug'
    | 'kicker'
    | 'summary'
    | 'body'
    | 'seo_title'
    | 'seo_description';

export type ArticleFormValues = {
    status: ArticleStatus;
    publish_at: string | null;
    category_id: number | null;
    author_id: number | null;
    tags: Option[];
    is_featured: boolean;
    is_breaking: boolean;
    featured_media_id: number | null;
    featured_media: MediaItem | null;
    video_url: string | null;
    video_media_id: number | null;
    video_media: MediaItem | null;
    translations: Translations<ArticleFields>;
};

export type Revision = {
    id: number;
    user: string | null;
    created_at: string | null;
    title: string | null;
};

type TagChoice = Option<number | null> & { isNew?: boolean };

const props = defineProps<{
    action: { url: string; method: 'post' | 'put' };
    initial: ArticleFormValues;
    statuses: StatusOption[];
    categories: Option[];
    authors: Option[];
    can: {
        publish: boolean;
        feature: boolean;
        breaking?: boolean;
        create_tags: boolean;
        upload_media: boolean;
    };
    /** The form holds someone's suggested changes; saving puts them live. */
    applyPending?: boolean;
    article?: {
        id: number;
        published_at: string | null;
        updated_at: string | null;
        reading_time: number;
        view_count: number;
        creator: string | null;
        can_delete: boolean;
    };
    revisions?: Revision[];
}>();

// Kept in script: a literal URL in a template attribute breaks vue-tsc's code generation.
const videoPlaceholder = 'https://www.youtube.com/watch?v=…';

const page = usePage();
const confirm = useConfirm();
const { names: localeNames } = useContentLanguages();
const frontendUrl = page.props.content.frontendUrl;
const timeZoneLabel = newsroomTimeZoneLabel();

const initial = clone(props.initial);
const form = useForm({
    ...initial,
    publish_at: toPickerDate(initial.publish_at),
    tags: initial.tags as TagChoice[],
    review_note: '',
});

const canBreaking = computed(() => props.can.breaking ?? props.can.feature);

// Live or scheduled stories edited without publish rights wait for an editor.
const needsApproval = computed(
    () =>
        !!props.article &&
        !props.can.publish &&
        ['published', 'scheduled'].includes(props.initial.status),
);

const isSendingBack = computed(
    () =>
        props.can.publish &&
        props.initial.status === 'review' &&
        form.status === 'draft',
);

// Who reads the note, or null when no note box is shown.
const noteAudience = computed<string | null>(() => {
    if (needsApproval.value) {
        return 'the editor';
    }

    if (isSendingBack.value) {
        return 'the reporter';
    }

    if (form.status === 'review' && props.initial.status !== 'review') {
        return 'the editor';
    }

    return null;
});

const statusSeverity = computed(
    () =>
        props.statuses.find((s) => s.value === form.status)?.severity ??
        'secondary',
);

useFormGuard(form);

// The main button says what saving will do with the chosen status.
const primaryAction = computed<{ label: string; icon: string }>(() => {
    const from = props.initial.status;

    if (needsApproval.value) {
        return { label: 'Send changes for approval', icon: 'pi pi-send' };
    }

    if (props.applyPending) {
        return { label: 'Approve and save', icon: 'pi pi-check' };
    }

    if (isSendingBack.value) {
        return { label: 'Send back to reporter', icon: 'pi pi-replay' };
    }

    switch (form.status) {
        case 'published':
            return from === 'published'
                ? { label: 'Update live story', icon: 'pi pi-check' }
                : { label: 'Publish now', icon: 'pi pi-send' };
        case 'scheduled':
            return {
                label: form.publish_at
                    ? `Schedule for ${formatDateTime(fromPickerDate(form.publish_at)!)}`
                    : 'Schedule',
                icon: 'pi pi-clock',
            };
        case 'review':
            return from === 'review'
                ? { label: 'Save changes', icon: 'pi pi-check' }
                : { label: 'Submit for review', icon: 'pi pi-inbox' };
        case 'archived':
            return from === 'archived'
                ? { label: 'Save changes', icon: 'pi pi-check' }
                : { label: 'Archive story', icon: 'pi pi-box' };
        default:
            if (from === 'published') {
                return { label: 'Unpublish and save', icon: 'pi pi-eye-slash' };
            }

            return props.article
                ? { label: 'Save draft', icon: 'pi pi-save' }
                : { label: 'Create draft', icon: 'pi pi-save' };
    }
});

function confirmationFor(): string | null {
    const from = props.initial.status;

    if (form.status === 'published' && from !== 'published') {
        return 'Publish this story now? Readers will see it on the public site within a few minutes.';
    }

    if (form.status === 'archived' && from !== 'archived') {
        return 'Archive this story? It will be removed from the public site.';
    }

    if (form.status === 'draft' && from === 'published') {
        return 'Unpublish this story? It will be hidden from the public site until it is published again.';
    }

    return null;
}

function submit(): void {
    const message = confirmationFor();

    if (!message) {
        send();

        return;
    }

    confirm.require({
        header: primaryAction.value.label,
        message,
        icon: 'pi pi-exclamation-circle',
        acceptProps: { label: primaryAction.value.label },
        rejectProps: { label: 'Cancel', severity: 'secondary', text: true },
        accept: send,
    });
}

function send(): void {
    form.transform((data) => ({
        status: data.status,
        publish_at:
            data.status === 'scheduled'
                ? fromPickerDate(data.publish_at)
                : null,
        category_id: data.category_id,
        author_id: data.author_id,
        tag_ids: data.tags
            .filter((t) => !t.isNew && t.value !== null)
            .map((t) => t.value),
        new_tags: data.tags.filter((t) => t.isNew).map((t) => t.label),
        is_featured: data.is_featured,
        is_breaking: data.is_breaking,
        review_note: noteAudience.value ? data.review_note || null : null,
        apply_pending: props.applyPending ?? false,
        featured_media_id: data.featured_media_id,
        video_url: data.video_url || null,
        video_media_id: data.video_media_id,
        translations: data.translations,
    })).submit(props.action.method, props.action.url, { preserveScroll: true });
}

const aiEnabled = computed(() => !!page.props.ai?.enabled);

function applyAi(locale: string, values: Partial<AiStoryFields>): void {
    Object.assign(form.translations[locale], values);
}

function addAiTags(tags: Option[], newTags: string[]): void {
    const chosen = new Set(form.tags.map((t) => t.label.toLowerCase()));
    const additions: TagChoice[] = [
        ...tags,
        ...newTags.map((label) => ({ value: null, label, isNew: true })),
    ].filter((t) => !chosen.has(t.label.toLowerCase()));

    form.tags = [...form.tags, ...additions];
}

// An AI category only fills an empty field; otherwise it is offered, not forced.
const suggestedCategory = ref<Option | null>(null);

function suggestCategory(id: number): void {
    if (form.category_id === null) {
        form.category_id = id;

        return;
    }

    if (form.category_id !== id) {
        suggestedCategory.value =
            props.categories.find((c) => c.value === id) ?? null;
    }
}

function useSuggestedCategory(): void {
    if (suggestedCategory.value) {
        form.category_id = suggestedCategory.value.value as number;
    }

    suggestedCategory.value = null;
}

function error(key: string): string | undefined {
    return (form.errors as Record<string, string | undefined>)[key];
}

// Tags: search existing ones, or offer to create what was typed.
const tagSuggestions = ref<TagChoice[]>([]);
const tagError = ref<string | null>(null);

async function completeTags(event: AutoCompleteCompleteEvent): Promise<void> {
    const term = event.query.trim();
    tagError.value = null;

    try {
        const result = await getJson<{ data: Option[] }>(
            searchTags.url({ query: { q: term } }),
        );
        const chosen = new Set(form.tags.map((t) => t.label.toLowerCase()));
        const found: TagChoice[] = result.data.filter(
            (t) => !chosen.has(t.label.toLowerCase()),
        );
        const exact = result.data.some((t) =>
            t.label.toLowerCase().split(' / ').includes(term.toLowerCase()),
        );

        if (
            term &&
            !exact &&
            props.can.create_tags &&
            !chosen.has(term.toLowerCase())
        ) {
            found.push({ value: null, label: term, isNew: true });
        }

        tagSuggestions.value = found;
    } catch (e) {
        tagError.value = errorMessage(e);
    }
}

// SEO preview (search result snippet).
function seoPreview(locale: string) {
    const t = form.translations[locale];
    const text = (html: string | null) =>
        (html ?? '')
            .replace(/<[^>]+>/g, ' ')
            .replace(/\s+/g, ' ')
            .trim();

    return {
        title: t.seo_title || t.title || 'Headline',
        description: (t.seo_description || t.summary || text(t.body)).slice(
            0,
            170,
        ),
        url: `${frontendUrl.replace(/^https?:\/\//, '')}${locale === page.props.content.defaultLocale ? '' : `/${locale}`}/…/${t.slug || 'slug'}`,
    };
}

function remove(): void {
    if (!props.article) {
        return;
    }

    confirm.require({
        header: 'Delete article',
        message:
            'Move this article to trash? It is removed from the site straight away.',
        icon: 'pi pi-exclamation-triangle',
        acceptProps: { label: 'Delete', severity: 'danger' },
        rejectProps: { label: 'Cancel', severity: 'secondary', text: true },
        accept: () => router.delete(destroy(props.article!.id).url),
    });
}

function restore(revision: Revision): void {
    if (!props.article) {
        return;
    }

    confirm.require({
        header: 'Restore revision',
        message: `Replace the current text with the version saved ${revision.created_at ? formatDateTime(revision.created_at) : ''}? Unsaved changes are lost; the current version stays in history.`,
        icon: 'pi pi-history',
        acceptProps: { label: 'Restore' },
        rejectProps: { label: 'Cancel', severity: 'secondary', text: true },
        accept: () =>
            router.post(
                restoreRevision([props.article!.id, revision.id]).url,
                {},
                { preserveScroll: true },
            ),
    });
}
</script>

<template>
    <form class="grid gap-4 xl:grid-cols-3" @submit.prevent="submit">
        <div class="space-y-4 xl:col-span-2">
            <section class="admin-panel">
                <div class="admin-panel__body">
                    <LocaleTabs
                        :errors="form.errors"
                        :filled="(locale) => !!form.translations[locale]?.title"
                    >
                        <template #default="{ locale }">
                            <div class="space-y-4">
                                <AiAssistant
                                    v-if="aiEnabled"
                                    :locale="locale"
                                    :translations="form.translations"
                                    :can-create-tags="can.create_tags"
                                    @apply="(values) => applyAi(locale, values)"
                                    @add-tags="addAiTags"
                                    @set-category="suggestCategory"
                                />
                                <FormField
                                    label="Headline"
                                    :input-id="`title-${locale}`"
                                    :error="
                                        error(`translations.${locale}.title`)
                                    "
                                >
                                    <InputText
                                        :id="`title-${locale}`"
                                        v-model="
                                            form.translations[locale].title
                                        "
                                        class="w-full !text-lg !font-semibold"
                                        :lang="locale"
                                        :invalid="
                                            !!error(
                                                `translations.${locale}.title`,
                                            )
                                        "
                                        :placeholder="`Headline in ${localeNames[locale] ?? locale}`"
                                    />
                                </FormField>
                                <div class="grid gap-4 md:grid-cols-3">
                                    <FormField
                                        label="Label above headline"
                                        help="Called a kicker in newsrooms: one or two words shown above the headline, such as Live, Exclusive or Analysis."
                                        :input-id="`kicker-${locale}`"
                                        :error="
                                            error(
                                                `translations.${locale}.kicker`,
                                            )
                                        "
                                        hint="Short label above the headline, e.g. “Live” or “Analysis”."
                                    >
                                        <InputText
                                            :id="`kicker-${locale}`"
                                            v-model="
                                                form.translations[locale].kicker
                                            "
                                            class="w-full"
                                            maxlength="80"
                                            :lang="locale"
                                        />
                                    </FormField>
                                    <FormField
                                        class="md:col-span-2"
                                        label="Summary"
                                        :input-id="`summary-${locale}`"
                                        :error="
                                            error(
                                                `translations.${locale}.summary`,
                                            )
                                        "
                                        hint="One or two sentences shown on cards and in search results."
                                    >
                                        <Textarea
                                            :id="`summary-${locale}`"
                                            v-model="
                                                form.translations[locale]
                                                    .summary
                                            "
                                            rows="2"
                                            auto-resize
                                            class="w-full"
                                            maxlength="600"
                                            :lang="locale"
                                        />
                                    </FormField>
                                </div>
                                <FormField
                                    label="Story"
                                    :input-id="`body-${locale}`"
                                    :error="
                                        error(`translations.${locale}.body`)
                                    "
                                >
                                    <RichEditor
                                        :id="`body-${locale}`"
                                        v-model="form.translations[locale].body"
                                        :ai-locale="locale"
                                        :invalid="
                                            !!error(
                                                `translations.${locale}.body`,
                                            )
                                        "
                                        :lang="locale"
                                    />
                                </FormField>

                                <details
                                    class="rounded-lg border border-border"
                                >
                                    <summary
                                        class="cursor-pointer px-3 py-2 text-sm font-medium"
                                    >
                                        <i class="pi pi-search mr-1 text-xs" />
                                        SEO and link
                                    </summary>
                                    <div
                                        class="grid gap-4 border-t border-border p-3 md:grid-cols-2"
                                    >
                                        <FormField
                                            label="Web address (slug)"
                                            help="The last part of the page address, e.g. heavy-rain-in-dhaka. Leave empty to make it from the title. If you change it later, old links forward to the new address."
                                            :input-id="`slug-${locale}`"
                                            :error="
                                                error(
                                                    `translations.${locale}.slug`,
                                                )
                                            "
                                            hint="Leave empty to build it from the headline."
                                        >
                                            <InputText
                                                :id="`slug-${locale}`"
                                                v-model="
                                                    form.translations[locale]
                                                        .slug
                                                "
                                                class="w-full"
                                                :lang="locale"
                                            />
                                            <SlugChangeNote
                                                :original="
                                                    props.initial.translations[
                                                        locale
                                                    ]?.slug
                                                "
                                                :current="
                                                    form.translations[locale]
                                                        .slug
                                                "
                                            />
                                        </FormField>
                                        <FormField
                                            :label="`SEO title (${(form.translations[locale].seo_title ?? '').length}/70)`"
                                            help="The headline Google shows in search results. Leave empty to use the story headline."
                                            :input-id="`seo-title-${locale}`"
                                            :error="
                                                error(
                                                    `translations.${locale}.seo_title`,
                                                )
                                            "
                                        >
                                            <InputText
                                                :id="`seo-title-${locale}`"
                                                v-model="
                                                    form.translations[locale]
                                                        .seo_title
                                                "
                                                class="w-full"
                                                maxlength="70"
                                                :lang="locale"
                                            />
                                        </FormField>
                                        <FormField
                                            class="md:col-span-2"
                                            :label="`SEO description (${(form.translations[locale].seo_description ?? '').length}/170)`"
                                            help="The short summary under the link in Google and on Facebook. Leave empty to use the summary."
                                            :input-id="`seo-description-${locale}`"
                                            :error="
                                                error(
                                                    `translations.${locale}.seo_description`,
                                                )
                                            "
                                        >
                                            <Textarea
                                                :id="`seo-description-${locale}`"
                                                v-model="
                                                    form.translations[locale]
                                                        .seo_description
                                                "
                                                rows="2"
                                                class="w-full"
                                                maxlength="170"
                                                :lang="locale"
                                            />
                                        </FormField>
                                        <div
                                            class="rounded-md bg-muted/50 p-3 md:col-span-2"
                                            :lang="locale"
                                        >
                                            <div
                                                class="text-xs text-emerald-700 dark:text-emerald-400"
                                            >
                                                {{ seoPreview(locale).url }}
                                            </div>
                                            <div
                                                class="truncate text-base text-blue-700 dark:text-blue-400"
                                            >
                                                {{ seoPreview(locale).title }}
                                            </div>
                                            <div
                                                class="line-clamp-2 text-xs text-muted-foreground"
                                            >
                                                {{
                                                    seoPreview(locale)
                                                        .description
                                                }}
                                            </div>
                                        </div>
                                    </div>
                                </details>
                            </div>
                        </template>
                    </LocaleTabs>
                </div>
            </section>
        </div>

        <div class="space-y-4">
            <section class="admin-panel">
                <header class="admin-panel__head admin-panel__head--split">
                    <div>
                        <h2>Publishing</h2>
                        <p v-if="article?.published_at">
                            {{
                                initial.status === 'published'
                                    ? 'Published'
                                    : 'First published'
                            }}
                            {{ formatDateTime(article.published_at) }}
                        </p>
                        <p v-else>Not published yet</p>
                    </div>
                    <Tag
                        :value="
                            statuses.find((s) => s.value === form.status)
                                ?.label ?? form.status
                        "
                        :severity="statusSeverity"
                    />
                </header>
                <div class="admin-panel__body space-y-4">
                    <FormField
                        label="Status"
                        input-id="status"
                        :error="form.errors.status"
                    >
                        <Select
                            v-model="form.status"
                            input-id="status"
                            :options="statuses"
                            option-label="label"
                            option-value="value"
                            class="w-full"
                            :invalid="!!form.errors.status"
                        />
                    </FormField>
                    <Message
                        v-if="needsApproval"
                        severity="info"
                        size="small"
                        variant="simple"
                    >
                        This story is
                        {{
                            initial.status === 'published'
                                ? 'live'
                                : 'scheduled'
                        }}. Your changes go to an editor first; readers keep
                        seeing the current version until they are approved.
                    </Message>
                    <Message
                        v-else-if="!can.publish"
                        severity="secondary"
                        size="small"
                        variant="simple"
                    >
                        When the story is ready, set the status to “In review”
                        and save. An editor checks and publishes it, and you are
                        notified.
                    </Message>
                    <FormField
                        v-if="noteAudience"
                        :label="`Note for ${noteAudience} (optional)`"
                        input-id="review_note"
                        :error="form.errors.review_note"
                        :hint="
                            isSendingBack
                                ? 'Say what needs to change. The reporter is notified with this note.'
                                : 'Shown on the story timeline and sent with the notification.'
                        "
                    >
                        <Textarea
                            id="review_note"
                            v-model="form.review_note"
                            rows="3"
                            auto-resize
                            maxlength="2000"
                            class="w-full"
                        />
                    </FormField>
                    <FormField
                        v-if="form.status === 'scheduled'"
                        label="Publish at"
                        input-id="publish_at"
                        :error="form.errors.publish_at"
                        :hint="
                            needsApproval
                                ? `${timeZoneLabel}. Only an editor can change the time.`
                                : `${timeZoneLabel}. The story goes live within a minute of this time.`
                        "
                    >
                        <DatePicker
                            v-model="form.publish_at"
                            input-id="publish_at"
                            :disabled="needsApproval"
                            show-time
                            hour-format="24"
                            :min-date="
                                toPickerDate(new Date().toISOString()) ??
                                undefined
                            "
                            show-icon
                            fluid
                        />
                    </FormField>
                    <div class="space-y-3">
                        <div>
                            <label
                                v-tooltip.left="
                                    canBreaking
                                        ? undefined
                                        : 'Only editors can mark a story as breaking.'
                                "
                                class="flex items-center gap-3 text-sm"
                                :class="{ 'opacity-60': !canBreaking }"
                            >
                                <ToggleSwitch
                                    v-model="form.is_breaking"
                                    :disabled="!canBreaking"
                                />
                                Breaking news
                            </label>
                            <p class="mt-1 pl-12 text-xs text-muted-foreground">
                                Puts this story in the red breaking ticker once
                                it is live (for 12 hours unless changed on the
                                Breaking desk).
                            </p>
                        </div>
                        <div>
                            <label
                                v-tooltip.left="
                                    can.feature
                                        ? undefined
                                        : 'Only editors can feature a story.'
                                "
                                class="flex items-center gap-3 text-sm"
                                :class="{ 'opacity-60': !can.feature }"
                            >
                                <ToggleSwitch
                                    v-model="form.is_featured"
                                    :disabled="!can.feature"
                                />
                                Featured on the homepage
                            </label>
                            <p class="mt-1 pl-12 text-xs text-muted-foreground">
                                Eligible for the homepage’s featured slots.
                            </p>
                        </div>
                    </div>
                    <dl
                        v-if="article"
                        class="grid grid-cols-2 gap-1 text-xs text-muted-foreground"
                    >
                        <dt>Reading time</dt>
                        <dd>{{ article.reading_time }} min</dd>
                        <dt>Views</dt>
                        <dd>{{ article.view_count.toLocaleString() }}</dd>
                        <template v-if="article.creator">
                            <dt>Created by</dt>
                            <dd>{{ article.creator }}</dd>
                        </template>
                        <template v-if="article.updated_at">
                            <dt>Last saved</dt>
                            <dd>
                                {{ formatDateTime(article.updated_at) }}
                            </dd>
                        </template>
                    </dl>
                </div>
                <footer class="admin-panel__footer flex-wrap">
                    <Button
                        v-if="article?.can_delete"
                        type="button"
                        icon="pi pi-trash"
                        severity="danger"
                        text
                        aria-label="Delete article"
                        class="mr-auto"
                        @click="remove"
                    />
                    <a
                        v-if="article"
                        :href="preview(article.id).url"
                        target="_blank"
                        rel="noopener"
                    >
                        <Button
                            type="button"
                            label="Preview"
                            icon="pi pi-eye"
                            severity="secondary"
                            outlined
                        />
                    </a>
                    <Link v-else :href="articlesIndex()">
                        <Button
                            type="button"
                            label="Cancel"
                            severity="secondary"
                            text
                        />
                    </Link>
                    <Button
                        type="submit"
                        :label="primaryAction.label"
                        :icon="primaryAction.icon"
                        :loading="form.processing"
                    />
                </footer>
            </section>

            <slot name="sidebar" />

            <section class="admin-panel">
                <header class="admin-panel__head">
                    <div>
                        <h2>Section and byline</h2>
                    </div>
                </header>
                <div class="admin-panel__body space-y-4">
                    <FormField
                        label="Category"
                        input-id="category_id"
                        :error="form.errors.category_id"
                    >
                        <Select
                            v-model="form.category_id"
                            input-id="category_id"
                            :options="categories"
                            option-label="label"
                            option-value="value"
                            placeholder="Choose a category"
                            filter
                            class="w-full"
                            :invalid="!!form.errors.category_id"
                        />
                    </FormField>
                    <div
                        v-if="suggestedCategory"
                        class="flex flex-wrap items-center gap-2 rounded-md border border-border bg-muted/50 px-3 py-2 text-sm"
                    >
                        <i class="pi pi-sparkles text-primary" />
                        <span class="mr-auto">
                            AI suggests
                            <strong>{{ suggestedCategory.label }}</strong>
                        </span>
                        <Button
                            type="button"
                            label="Use it"
                            size="small"
                            @click="useSuggestedCategory"
                        />
                        <Button
                            type="button"
                            label="Keep mine"
                            size="small"
                            severity="secondary"
                            text
                            @click="suggestedCategory = null"
                        />
                    </div>
                    <FormField
                        label="Author"
                        input-id="author_id"
                        :error="form.errors.author_id"
                    >
                        <Select
                            v-model="form.author_id"
                            input-id="author_id"
                            :options="authors"
                            option-label="label"
                            option-value="value"
                            placeholder="No byline"
                            show-clear
                            filter
                            class="w-full"
                        />
                    </FormField>
                    <FormField
                        label="Tags"
                        input-id="tags"
                        :error="
                            tagError ?? error('tag_ids') ?? error('new_tags')
                        "
                        :hint="
                            can.create_tags
                                ? 'Type to search, or add a new tag.'
                                : 'Type to search existing tags.'
                        "
                    >
                        <AutoComplete
                            v-model="form.tags"
                            input-id="tags"
                            multiple
                            fluid
                            aria-label="Tags"
                            :pt="{
                                inputMultiple: {
                                    'aria-label': 'Selected tags',
                                },
                            }"
                            :suggestions="tagSuggestions"
                            option-label="label"
                            :delay="250"
                            @complete="completeTags"
                        >
                            <template #option="{ option }">
                                <span v-if="option.isNew"
                                    ><i class="pi pi-plus mr-1 text-xs" /> Add
                                    “{{ option.label }}”</span
                                >
                                <span v-else>{{ option.label }}</span>
                            </template>
                        </AutoComplete>
                    </FormField>
                </div>
            </section>

            <section class="admin-panel">
                <header class="admin-panel__head">
                    <div>
                        <h2>Featured image</h2>
                        <p>
                            Shown on cards, at the top of the story and when
                            shared.
                        </p>
                    </div>
                </header>
                <div class="admin-panel__body">
                    <MediaField
                        v-model="form.featured_media_id"
                        v-model:media="form.featured_media"
                    />
                    <Message
                        v-if="form.errors.featured_media_id"
                        severity="error"
                        size="small"
                        variant="simple"
                    >
                        {{ form.errors.featured_media_id }}
                    </Message>
                </div>
            </section>

            <section class="admin-panel">
                <header class="admin-panel__head">
                    <div>
                        <h2>Video</h2>
                        <p>A YouTube or Facebook link, or an uploaded clip.</p>
                    </div>
                </header>
                <div class="admin-panel__body space-y-4">
                    <FormField
                        label="Video link"
                        input-id="video_url"
                        :error="form.errors.video_url"
                    >
                        <InputText
                            id="video_url"
                            v-model="form.video_url"
                            type="url"
                            class="w-full"
                            :placeholder="videoPlaceholder"
                            :invalid="!!form.errors.video_url"
                        />
                    </FormField>
                    <FormField
                        label="Or uploaded video"
                        :error="form.errors.video_media_id"
                    >
                        <MediaField
                            v-model="form.video_media_id"
                            v-model:media="form.video_media"
                            type="video"
                            label="Choose video"
                        />
                    </FormField>
                </div>
            </section>

            <section v-if="revisions?.length" class="admin-panel">
                <header class="admin-panel__head">
                    <div>
                        <h2>History</h2>
                        <p>Earlier versions, newest first.</p>
                    </div>
                </header>
                <ul class="divide-y divide-border">
                    <li
                        v-for="revision in revisions"
                        :key="revision.id"
                        class="flex items-center justify-between gap-2 px-4 py-2"
                    >
                        <div class="min-w-0">
                            <div class="truncate text-sm">
                                {{ revision.title ?? 'Untitled' }}
                            </div>
                            <div class="text-xs text-muted-foreground">
                                {{
                                    revision.created_at
                                        ? formatDateTime(revision.created_at)
                                        : ''
                                }}
                                <template v-if="revision.user">
                                    · {{ revision.user }}</template
                                >
                            </div>
                        </div>
                        <Button
                            type="button"
                            icon="pi pi-history"
                            size="small"
                            text
                            rounded
                            aria-label="Restore this version"
                            @click="restore(revision)"
                        />
                    </li>
                </ul>
            </section>
        </div>
    </form>
</template>
