<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { Sparkles } from '@lucide/vue';
import Button from 'primevue/button';
import Dialog from 'primevue/dialog';
import Message from 'primevue/message';
import Select from 'primevue/select';
import Textarea from 'primevue/textarea';
import { useConfirm } from 'primevue/useconfirm';
import { computed, ref } from 'vue';
import FormField from '@/components/content/FormField.vue';
import { errorMessage, postJson } from '@/lib/http';
import {
    draft as draftRoute,
    headlines as headlinesRoute,
    seo as seoRoute,
    summary as summaryRoute,
    tags as tagsRoute,
    translate as translateRoute,
} from '@/routes/ai';
import type {
    AiDraftLength,
    AiTool,
    AiStoryFields,
    AiTagSuggestions,
    Option,
} from '@/types/content';

/**
 * AI suggestions for one language of the article. Results are only shown;
 * the editor applies them, and filled fields are confirmed before they change.
 */
type Field = keyof AiStoryFields;
type Tool = 'headlines' | 'summary' | 'seo' | 'tags' | 'translate' | 'draft';

const props = defineProps<{
    locale: string;
    translations: Record<string, Partial<Record<string, string | null>>>;
    canCreateTags: boolean;
}>();

const emit = defineEmits<{
    apply: [values: Partial<AiStoryFields>];
    addTags: [tags: Option[], newTags: string[]];
    setCategory: [id: number];
}>();

const page = usePage();
const confirm = useConfirm();

const canDraft = computed(() => !!page.props.ai?.canDraft);
const tools = computed<AiTool[]>(() => page.props.ai?.tools ?? []);
const has = (tool: AiTool): boolean => tools.value.includes(tool);
/** Something to show: an admin may have switched every tool off. */
const anyTool = computed(
    () =>
        canDraft.value ||
        (['headlines', 'summary', 'seo', 'tags', 'translate'] as const).some(
            has,
        ),
);
const localeNames = computed(() => page.props.content.localeNames);
const current = computed(() => props.translations[props.locale] ?? {});

const busy = ref<Tool | null>(null);
const error = ref<string | null>(null);
const result = ref<
    | { tool: 'headlines'; headlines: string[]; kicker: string }
    | { tool: 'summary'; summary: string }
    | { tool: 'seo'; seo_title: string; seo_description: string }
    | ({ tool: 'tags' } & AiTagSuggestions)
    | ({ tool: 'translate'; from: string } & AiStoryFields)
    | ({ tool: 'draft' } & Omit<AiStoryFields, 'seo_title' | 'seo_description'>)
    | null
>(null);

/** Another language that already has text, to translate from. */
const translateFrom = computed(() =>
    page.props.content.locales.find(
        (code) =>
            code !== props.locale &&
            !!(
                props.translations[code]?.title ||
                props.translations[code]?.body
            ),
    ),
);

const hasStory = computed(
    () => !!(current.value.title?.trim() || plain(current.value.body ?? '')),
);

function plain(html: string): string {
    return html
        .replace(/<[^>]+>/g, ' ')
        .replace(/\s+/g, ' ')
        .trim();
}

function story() {
    return {
        locale: props.locale,
        title: current.value.title ?? null,
        summary: current.value.summary ?? null,
        body: current.value.body ?? null,
    };
}

async function run<T>(
    tool: Tool,
    url: string,
    body: Record<string, unknown>,
): Promise<T | null> {
    busy.value = tool;
    error.value = null;

    try {
        const response = await postJson<{ data: T }>(url, body);

        return response.data;
    } catch (failure) {
        error.value = errorMessage(failure);

        return null;
    } finally {
        busy.value = null;
    }
}

async function suggestHeadlines(): Promise<void> {
    const data = await run<{ headlines: string[]; kicker: string }>(
        'headlines',
        headlinesRoute.url(),
        story(),
    );
    result.value = data ? { tool: 'headlines', ...data } : null;
}

async function suggestSummary(): Promise<void> {
    const data = await run<{ summary: string }>(
        'summary',
        summaryRoute.url(),
        story(),
    );
    result.value = data ? { tool: 'summary', ...data } : null;
}

async function suggestSeo(): Promise<void> {
    const data = await run<{ seo_title: string; seo_description: string }>(
        'seo',
        seoRoute.url(),
        story(),
    );
    result.value = data ? { tool: 'seo', ...data } : null;
}

async function suggestTags(): Promise<void> {
    const data = await run<AiTagSuggestions>('tags', tagsRoute.url(), story());
    result.value = data ? { tool: 'tags', ...data } : null;
}

async function translate(): Promise<void> {
    const from = translateFrom.value;

    if (!from) {
        return;
    }

    const source = props.translations[from] ?? {};
    const data = await run<AiStoryFields>('translate', translateRoute.url(), {
        from,
        to: props.locale,
        fields: {
            title: source.title ?? null,
            kicker: source.kicker ?? null,
            summary: source.summary ?? null,
            body: source.body ?? null,
            seo_title: source.seo_title ?? null,
            seo_description: source.seo_description ?? null,
        },
    });
    result.value = data ? { tool: 'translate', from, ...data } : null;
}

// Draft from notes.
const draftOpen = ref(false);
const notes = ref('');
const length = ref<AiDraftLength>('standard');
const lengths: { value: AiDraftLength; label: string }[] = [
    { value: 'short', label: 'Short (about 250 words)' },
    { value: 'standard', label: 'Standard (about 500 words)' },
    { value: 'long', label: 'Long (about 900 words)' },
];

async function writeDraft(): Promise<void> {
    const data = await run<
        Omit<AiStoryFields, 'seo_title' | 'seo_description'>
    >('draft', draftRoute.url(), {
        locale: props.locale,
        notes: notes.value,
        length: length.value,
    });

    if (data) {
        result.value = { tool: 'draft', ...data };
        draftOpen.value = false;
    }
}

const labels: Record<Field, string> = {
    title: 'headline',
    kicker: 'kicker',
    summary: 'summary',
    body: 'story',
    seo_title: 'SEO title',
    seo_description: 'SEO description',
};

/** Apply values, asking first when they would replace text already written. */
function apply(values: Partial<AiStoryFields>): void {
    const entries = Object.entries(values).filter(([, value]) => value) as [
        Field,
        string,
    ][];
    const clean = Object.fromEntries(entries) as Partial<AiStoryFields>;
    const replaced = entries
        .filter(([field, value]) => {
            const existing = current.value[field];

            return (
                !!(field === 'body'
                    ? plain(existing ?? '')
                    : existing?.trim()) && existing !== value
            );
        })
        .map(([field]) => labels[field]);

    if (replaced.length === 0) {
        emit('apply', clean);

        return;
    }

    confirm.require({
        header: 'Replace your text?',
        message: `This replaces the current ${replaced.join(', ')}. Text that has not been saved yet cannot be brought back.`,
        icon: 'pi pi-exclamation-triangle',
        acceptProps: { label: 'Replace' },
        rejectProps: { label: 'Cancel', severity: 'secondary', text: true },
        accept: () => emit('apply', clean),
    });
}

function applyTags(): void {
    if (result.value?.tool !== 'tags') {
        return;
    }

    emit(
        'addTags',
        result.value.tags,
        props.canCreateTags ? result.value.new_tags : [],
    );

    if (result.value.category) {
        emit('setCategory', result.value.category.value);
    }

    result.value = null;
}

function preview(html: string, size = 280): string {
    const text = plain(html);

    return text.length > size ? `${text.slice(0, size)}…` : text;
}
</script>

<template>
    <section
        v-if="anyTool"
        class="rounded-lg border border-dashed border-border bg-muted/30 p-3"
        :aria-label="`AI assistant (${localeNames[locale] ?? locale})`"
        data-test="ai-assistant"
    >
        <div class="flex flex-wrap items-center gap-2">
            <span
                class="mr-1 inline-flex items-center gap-1 text-sm font-medium"
            >
                <Sparkles class="size-4" aria-hidden="true" />
                AI assistant
            </span>
            <Button
                v-if="has('headlines')"
                label="Headlines"
                size="small"
                severity="secondary"
                outlined
                :loading="busy === 'headlines'"
                :disabled="!!busy || !hasStory"
                @click="suggestHeadlines"
            />
            <Button
                v-if="has('summary')"
                label="Summary"
                size="small"
                severity="secondary"
                outlined
                :loading="busy === 'summary'"
                :disabled="!!busy || !hasStory"
                @click="suggestSummary"
            />
            <Button
                v-if="has('seo')"
                label="SEO"
                size="small"
                severity="secondary"
                outlined
                :loading="busy === 'seo'"
                :disabled="!!busy || !hasStory"
                @click="suggestSeo"
            />
            <Button
                v-if="has('tags')"
                label="Tags & category"
                size="small"
                severity="secondary"
                outlined
                :loading="busy === 'tags'"
                :disabled="!!busy || !hasStory"
                @click="suggestTags"
            />
            <Button
                v-if="translateFrom && has('translate')"
                :label="`Translate from ${localeNames[translateFrom] ?? translateFrom}`"
                size="small"
                severity="secondary"
                outlined
                :loading="busy === 'translate'"
                :disabled="!!busy"
                @click="translate"
            />
            <Button
                v-if="canDraft"
                label="Draft from notes"
                size="small"
                severity="secondary"
                outlined
                :disabled="!!busy"
                @click="draftOpen = true"
            />
        </div>

        <p
            v-if="!hasStory && !translateFrom"
            class="mt-2 text-xs text-muted-foreground"
        >
            Write a headline or some of the story to get suggestions<span
                v-if="canDraft"
                >, or draft it from your notes</span
            >.
        </p>

        <div aria-live="polite">
            <Message
                v-if="error"
                severity="error"
                size="small"
                class="mt-3"
                closable
                @close="error = null"
            >
                {{ error }}
            </Message>

            <div
                v-if="result"
                class="mt-3 space-y-2 rounded-md border border-border bg-background p-3 text-sm"
                :lang="locale"
            >
                <template v-if="result.tool === 'headlines'">
                    <p class="font-medium">Pick a headline</p>
                    <ul class="space-y-1">
                        <li
                            v-for="headline in result.headlines"
                            :key="headline"
                            class="flex items-start justify-between gap-2"
                        >
                            <span>{{ headline }}</span>
                            <Button
                                label="Use"
                                size="small"
                                text
                                @click="apply({ title: headline })"
                            />
                        </li>
                    </ul>
                    <div
                        v-if="result.kicker"
                        class="flex items-center justify-between gap-2 border-t border-border pt-2"
                    >
                        <span
                            ><span class="text-muted-foreground"
                                >Label above headline:</span
                            >
                            {{ result.kicker }}</span
                        >
                        <Button
                            label="Use"
                            size="small"
                            text
                            @click="apply({ kicker: result.kicker })"
                        />
                    </div>
                </template>

                <template v-else-if="result.tool === 'summary'">
                    <p>{{ result.summary }}</p>
                    <Button
                        label="Use as summary"
                        size="small"
                        @click="apply({ summary: result.summary })"
                    />
                </template>

                <template v-else-if="result.tool === 'seo'">
                    <p>
                        <span class="text-muted-foreground"
                            >Title ({{ result.seo_title.length }}/70):</span
                        >
                        {{ result.seo_title }}
                    </p>
                    <p>
                        <span class="text-muted-foreground"
                            >Description ({{
                                result.seo_description.length
                            }}/170):</span
                        >
                        {{ result.seo_description }}
                    </p>
                    <Button
                        label="Use both"
                        size="small"
                        @click="
                            apply({
                                seo_title: result.seo_title,
                                seo_description: result.seo_description,
                            })
                        "
                    />
                </template>

                <template v-else-if="result.tool === 'tags'">
                    <p v-if="result.tags.length" class="flex flex-wrap gap-1">
                        <span class="text-muted-foreground"
                            >Existing tags:</span
                        >
                        <span
                            v-for="tag in result.tags"
                            :key="tag.value"
                            class="rounded bg-muted px-2 py-0.5"
                            >{{ tag.label }}</span
                        >
                    </p>
                    <p
                        v-if="canCreateTags && result.new_tags.length"
                        class="flex flex-wrap gap-1"
                    >
                        <span class="text-muted-foreground">New tags:</span>
                        <span
                            v-for="tag in result.new_tags"
                            :key="tag"
                            class="rounded border border-border px-2 py-0.5"
                            >{{ tag }}</span
                        >
                    </p>
                    <p v-if="result.category">
                        <span class="text-muted-foreground">Category:</span>
                        {{ result.category.label }}
                    </p>
                    <p
                        v-if="
                            !result.tags.length &&
                            !(canCreateTags && result.new_tags.length) &&
                            !result.category
                        "
                        class="text-muted-foreground"
                    >
                        No suggestions this time.
                    </p>
                    <Button
                        v-else
                        label="Add to article"
                        size="small"
                        @click="applyTags"
                    />
                </template>

                <template
                    v-else-if="
                        result.tool === 'translate' || result.tool === 'draft'
                    "
                >
                    <p class="text-muted-foreground">
                        {{
                            result.tool === 'translate'
                                ? `Translated from ${localeNames[result.from] ?? result.from}`
                                : 'Draft from your notes'
                        }}
                        — check every fact before saving.
                    </p>
                    <p class="font-semibold">{{ result.title }}</p>
                    <p v-if="result.summary">{{ result.summary }}</p>
                    <p class="text-muted-foreground">
                        {{ preview(result.body) }}
                    </p>
                    <Button
                        label="Use all fields"
                        size="small"
                        @click="
                            apply(
                                result.tool === 'translate'
                                    ? {
                                          title: result.title,
                                          kicker: result.kicker,
                                          summary: result.summary,
                                          body: result.body,
                                          seo_title: result.seo_title,
                                          seo_description:
                                              result.seo_description,
                                      }
                                    : {
                                          title: result.title,
                                          kicker: result.kicker,
                                          summary: result.summary,
                                          body: result.body,
                                      },
                            )
                        "
                    />
                </template>

                <div class="flex justify-end">
                    <Button
                        label="Dismiss"
                        size="small"
                        severity="secondary"
                        text
                        @click="result = null"
                    />
                </div>
            </div>
        </div>

        <Dialog
            v-model:visible="draftOpen"
            modal
            header="Draft a story from notes"
            class="w-full max-w-2xl"
        >
            <div class="space-y-4">
                <p class="text-sm text-muted-foreground">
                    Paste your notes, facts and quotes. The draft uses only what
                    you give it, in
                    {{ localeNames[locale] ?? locale }}.
                </p>
                <FormField
                    label="Notes"
                    :input-id="`ai-notes-${locale}`"
                    hint="At least a few sentences."
                >
                    <Textarea
                        :id="`ai-notes-${locale}`"
                        v-model="notes"
                        rows="10"
                        class="w-full"
                        :lang="locale"
                        maxlength="20000"
                    />
                </FormField>
                <FormField label="Length" :input-id="`ai-length-${locale}`">
                    <Select
                        v-model="length"
                        :input-id="`ai-length-${locale}`"
                        :options="lengths"
                        option-label="label"
                        option-value="value"
                        class="w-full"
                    />
                </FormField>
                <Message v-if="error" severity="error" size="small">{{
                    error
                }}</Message>
            </div>
            <template #footer>
                <Button
                    label="Cancel"
                    severity="secondary"
                    text
                    @click="draftOpen = false"
                />
                <Button
                    label="Write draft"
                    :loading="busy === 'draft'"
                    :disabled="notes.trim().length < 30 || !!busy"
                    @click="writeDraft"
                />
            </template>
        </Dialog>
    </section>
</template>
