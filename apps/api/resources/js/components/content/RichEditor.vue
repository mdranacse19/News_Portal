<script setup lang="ts">
import {
    Bold,
    Heading2,
    Heading3,
    ImagePlus,
    Italic,
    Link as LinkIcon,
    List,
    ListOrdered,
    Minus,
    Quote,
    Redo2,
    Sparkles,
    Strikethrough,
    Underline,
    Undo2,
    Video,
} from '@lucide/vue';
import Image from '@tiptap/extension-image';
import Youtube from '@tiptap/extension-youtube';
import StarterKit from '@tiptap/starter-kit';
import { EditorContent, useEditor } from '@tiptap/vue-3';
import { usePage } from '@inertiajs/vue3';
import Button from 'primevue/button';
import Message from 'primevue/message';
import type { Component } from 'vue';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import MediaPicker from '@/components/media/MediaPicker.vue';
import { errorMessage, postJson } from '@/lib/http';
import { rewrite as rewriteRoute } from '@/routes/ai';
import type { AiRewriteAction, MediaItem } from '@/types/content';

/**
 * Article body editor. Produces plain semantic HTML (h2/h3, lists, quotes,
 * links, images, YouTube embeds) that the server sanitises on save.
 */
const props = defineProps<{
    id?: string;
    invalid?: boolean;
    placeholder?: string;
    /** Language of the text; turns on the AI rewrite tool when the assistant is enabled. */
    aiLocale?: string;
}>();

const model = defineModel<string | null>({ default: '' });
const pickerOpen = ref(false);

const editor = useEditor({
    content: model.value ?? '',
    extensions: [
        StarterKit.configure({
            heading: { levels: [2, 3, 4] },
            link: {
                openOnClick: false,
                HTMLAttributes: { rel: 'noopener', target: '_blank' },
            },
        }),
        Image,
        Youtube.configure({ nocookie: true, width: 640, height: 360 }),
    ],
    editorProps: {
        attributes: {
            class: 'rich-editor__content',
            ...(props.id ? { id: props.id } : {}),
            'aria-label': props.placeholder ?? 'Article body',
        },
    },
    onUpdate: ({ editor: instance }) => {
        model.value = instance.isEmpty ? '' : instance.getHTML();
    },
});

watch(model, (value) => {
    const instance = editor.value;

    if (instance && (value ?? '') !== instance.getHTML()) {
        instance.commands.setContent(value ?? '', { emitUpdate: false });
    }
});

onBeforeUnmount(() => editor.value?.destroy());

function setLink(): void {
    const instance = editor.value;

    if (!instance) {
        return;
    }

    const previous = instance.getAttributes('link').href as string | undefined;
    const url = window.prompt(
        'Link address (leave empty to remove)',
        previous ?? 'https://',
    );

    if (url === null) {
        return;
    }

    if (url === '' || url === 'https://') {
        instance.chain().focus().extendMarkRange('link').unsetLink().run();

        return;
    }

    instance
        .chain()
        .focus()
        .extendMarkRange('link')
        .setLink({ href: url })
        .run();
}

function addYoutube(): void {
    const url = window.prompt('YouTube link');

    if (url) {
        editor.value?.chain().focus().setYoutubeVideo({ src: url }).run();
    }
}

function insertImage(media: MediaItem): void {
    editor.value
        ?.chain()
        .focus()
        .setImage({ src: media.url, alt: media.alt?.en ?? media.alt?.bn ?? '' })
        .run();
}

// AI rewrite of the selected passage.
const page = usePage();
const aiEnabled = computed(
    () =>
        !!props.aiLocale &&
        !!page.props.ai?.enabled &&
        !!page.props.ai.tools?.includes('rewrite'),
);
const rewrite = ref<{
    from: number;
    to: number;
    original: string;
    result: string | null;
    busy: AiRewriteAction | null;
    error: string | null;
} | null>(null);
const rewriteActions: { value: AiRewriteAction; label: string }[] = [
    { value: 'improve', label: 'Improve' },
    { value: 'shorten', label: 'Shorten' },
    { value: 'expand', label: 'Expand' },
    { value: 'grammar', label: 'Fix grammar' },
    { value: 'formal', label: 'More formal' },
    { value: 'simple', label: 'Simpler' },
];

function openRewrite(): void {
    const instance = editor.value;

    if (!instance) {
        return;
    }

    const { from, to } = instance.state.selection;
    const original = instance.state.doc.textBetween(from, to, '\n\n').trim();

    rewrite.value = {
        from,
        to,
        original,
        result: null,
        busy: null,
        error: original ? null : 'Select the text you want to rewrite first.',
    };
}

async function runRewrite(action: AiRewriteAction): Promise<void> {
    const state = rewrite.value;

    if (!state || !state.original || !props.aiLocale) {
        return;
    }

    state.busy = action;
    state.error = null;

    try {
        const response = await postJson<{ data: { text: string } }>(
            rewriteRoute.url(),
            {
                locale: props.aiLocale,
                action,
                text: state.original,
                context: model.value ?? '',
            },
        );
        state.result = response.data.text;
    } catch (failure) {
        state.error = errorMessage(failure);
    } finally {
        state.busy = null;
    }
}

function escapeHtml(text: string): string {
    return text
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');
}

function acceptRewrite(): void {
    const instance = editor.value;
    const state = rewrite.value;

    if (!instance || !state?.result) {
        return;
    }

    if (
        instance.state.doc.textBetween(state.from, state.to, '\n\n').trim() !==
        state.original
    ) {
        state.error = 'The text changed in the meantime. Select it again.';

        return;
    }

    const paragraphs = state.result
        .split(/\n{2,}/)
        .map((part) => part.trim())
        .filter(Boolean);
    const content =
        paragraphs.length > 1
            ? paragraphs.map((part) => `<p>${escapeHtml(part)}</p>`).join('')
            : escapeHtml(paragraphs[0] ?? '');

    // One transaction, so a single Undo restores the original passage.
    instance
        .chain()
        .focus()
        .insertContentAt({ from: state.from, to: state.to }, content)
        .run();
    rewrite.value = null;
}

type ToolbarButton = {
    label: string;
    icon: Component;
    run: () => void;
    active?: () => boolean;
};

const buttons: (ToolbarButton | 'divider')[] = [
    {
        label: 'Bold',
        icon: Bold,
        run: () => editor.value?.chain().focus().toggleBold().run(),
        active: () => !!editor.value?.isActive('bold'),
    },
    {
        label: 'Italic',
        icon: Italic,
        run: () => editor.value?.chain().focus().toggleItalic().run(),
        active: () => !!editor.value?.isActive('italic'),
    },
    {
        label: 'Underline',
        icon: Underline,
        run: () => editor.value?.chain().focus().toggleUnderline().run(),
        active: () => !!editor.value?.isActive('underline'),
    },
    {
        label: 'Strikethrough',
        icon: Strikethrough,
        run: () => editor.value?.chain().focus().toggleStrike().run(),
        active: () => !!editor.value?.isActive('strike'),
    },
    'divider',
    {
        label: 'Heading',
        icon: Heading2,
        run: () =>
            editor.value?.chain().focus().toggleHeading({ level: 2 }).run(),
        active: () => !!editor.value?.isActive('heading', { level: 2 }),
    },
    {
        label: 'Subheading',
        icon: Heading3,
        run: () =>
            editor.value?.chain().focus().toggleHeading({ level: 3 }).run(),
        active: () => !!editor.value?.isActive('heading', { level: 3 }),
    },
    {
        label: 'Bullet list',
        icon: List,
        run: () => editor.value?.chain().focus().toggleBulletList().run(),
        active: () => !!editor.value?.isActive('bulletList'),
    },
    {
        label: 'Numbered list',
        icon: ListOrdered,
        run: () => editor.value?.chain().focus().toggleOrderedList().run(),
        active: () => !!editor.value?.isActive('orderedList'),
    },
    {
        label: 'Quote',
        icon: Quote,
        run: () => editor.value?.chain().focus().toggleBlockquote().run(),
        active: () => !!editor.value?.isActive('blockquote'),
    },
    {
        label: 'Divider line',
        icon: Minus,
        run: () => editor.value?.chain().focus().setHorizontalRule().run(),
    },
    'divider',
    {
        label: 'Link',
        icon: LinkIcon,
        run: setLink,
        active: () => !!editor.value?.isActive('link'),
    },
    {
        label: 'Image from library',
        icon: ImagePlus,
        run: () => (pickerOpen.value = true),
    },
    { label: 'YouTube video', icon: Video, run: addYoutube },
    'divider',
    {
        label: 'Undo',
        icon: Undo2,
        run: () => editor.value?.chain().focus().undo().run(),
    },
    {
        label: 'Redo',
        icon: Redo2,
        run: () => editor.value?.chain().focus().redo().run(),
    },
];
</script>

<template>
    <div
        class="rich-editor overflow-hidden rounded-md border bg-card"
        :class="invalid ? 'border-destructive' : 'border-border'"
    >
        <div
            class="flex flex-wrap items-center gap-0.5 border-b border-border bg-muted/50 px-1.5 py-1"
            role="toolbar"
            aria-label="Formatting"
        >
            <template v-for="(button, i) in buttons" :key="i">
                <span
                    v-if="button === 'divider'"
                    class="mx-1 h-5 w-px bg-border"
                />
                <button
                    v-else
                    v-tooltip.top="button.label"
                    type="button"
                    class="inline-flex size-8 items-center justify-center rounded text-muted-foreground hover:bg-background hover:text-foreground"
                    :class="{
                        'bg-background text-primary shadow-xs':
                            button.active?.(),
                    }"
                    :aria-label="button.label"
                    :aria-pressed="button.active ? button.active() : undefined"
                    @click="button.run"
                >
                    <component :is="button.icon" class="size-4" />
                </button>
            </template>
            <template v-if="aiEnabled">
                <span class="mx-1 h-5 w-px bg-border" />
                <button
                    v-tooltip.top="'Rewrite selection with AI'"
                    type="button"
                    class="inline-flex h-8 items-center gap-1 rounded px-2 text-sm text-muted-foreground hover:bg-background hover:text-foreground"
                    aria-label="Rewrite selection with AI"
                    :aria-expanded="!!rewrite"
                    data-test="ai-rewrite"
                    @mousedown.prevent
                    @click="openRewrite"
                >
                    <Sparkles class="size-4" aria-hidden="true" />
                    Rewrite
                </button>
            </template>
        </div>
        <div
            v-if="rewrite"
            class="space-y-2 border-b border-border bg-muted/30 p-3 text-sm"
            aria-live="polite"
            :lang="aiLocale"
        >
            <template v-if="rewrite.original && !rewrite.result">
                <p class="line-clamp-3 text-muted-foreground">
                    “{{ rewrite.original }}”
                </p>
                <div class="flex flex-wrap gap-1">
                    <Button
                        v-for="action in rewriteActions"
                        :key="action.value"
                        :label="action.label"
                        size="small"
                        severity="secondary"
                        outlined
                        :loading="rewrite.busy === action.value"
                        :disabled="!!rewrite.busy"
                        @click="runRewrite(action.value)"
                    />
                </div>
            </template>
            <template v-if="rewrite.result">
                <p class="text-muted-foreground line-through decoration-1">
                    {{ rewrite.original }}
                </p>
                <p class="whitespace-pre-line">{{ rewrite.result }}</p>
                <div class="flex gap-2">
                    <Button
                        label="Replace"
                        size="small"
                        @click="acceptRewrite"
                    />
                    <Button
                        label="Try another"
                        size="small"
                        severity="secondary"
                        text
                        @click="rewrite.result = null"
                    />
                </div>
            </template>
            <Message v-if="rewrite.error" severity="warn" size="small">{{
                rewrite.error
            }}</Message>
            <div class="flex justify-end">
                <Button
                    label="Close"
                    size="small"
                    severity="secondary"
                    text
                    @click="rewrite = null"
                />
            </div>
        </div>
        <EditorContent :editor="editor" />
        <MediaPicker
            v-model:visible="pickerOpen"
            type="image"
            title="Insert image"
            @select="insertImage"
        />
    </div>
</template>
