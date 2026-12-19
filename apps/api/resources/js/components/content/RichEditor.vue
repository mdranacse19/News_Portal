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
    Strikethrough,
    Underline,
    Undo2,
    Video,
} from '@lucide/vue';
import Image from '@tiptap/extension-image';
import Youtube from '@tiptap/extension-youtube';
import StarterKit from '@tiptap/starter-kit';
import { EditorContent, useEditor } from '@tiptap/vue-3';
import type { Component } from 'vue';
import { onBeforeUnmount, ref, watch } from 'vue';
import MediaPicker from '@/components/media/MediaPicker.vue';
import type { MediaItem } from '@/types/content';

/**
 * Article body editor. Produces plain semantic HTML (h2/h3, lists, quotes,
 * links, images, YouTube embeds) that the server sanitises on save.
 */
const props = defineProps<{
    id?: string;
    invalid?: boolean;
    placeholder?: string;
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
        :class="invalid ? 'border-red-500' : 'border-border'"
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
                        'bg-background text-[#b80000] shadow-xs':
                            button.active?.(),
                    }"
                    :aria-label="button.label"
                    :aria-pressed="button.active ? button.active() : undefined"
                    @click="button.run"
                >
                    <component :is="button.icon" class="size-4" />
                </button>
            </template>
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
