<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import Button from 'primevue/button';
import Textarea from 'primevue/textarea';
import { formatDateTime } from '@/lib/datetime';
import { store as storeNote } from '@/routes/articles/notes';

export type StoryNote = {
    id: number;
    kind: string;
    body: string | null;
    user: string | null;
    created_at: string | null;
};

const props = defineProps<{ articleId: number; notes: StoryNote[] }>();

const events: Record<string, { label: string; icon: string }> = {
    note: { label: 'left a note', icon: 'pi pi-comment' },
    submitted: { label: 'sent it for review', icon: 'pi pi-inbox' },
    sent_back: { label: 'sent it back for changes', icon: 'pi pi-replay' },
    scheduled: { label: 'scheduled it', icon: 'pi pi-clock' },
    published: { label: 'published it', icon: 'pi pi-send' },
    unpublished: { label: 'took it off the site', icon: 'pi pi-eye-slash' },
    changes_proposed: { label: 'suggested changes', icon: 'pi pi-pencil' },
    changes_applied: { label: 'approved the changes', icon: 'pi pi-check' },
    changes_discarded: { label: 'discarded the changes', icon: 'pi pi-times' },
};

const form = useForm({ body: '' });

function describe(note: StoryNote): string {
    const event = events[note.kind]?.label ?? note.kind;

    if (!note.user) {
        return note.kind === 'published' ? 'Went live as scheduled' : event;
    }

    return `${note.user} ${event}`;
}

function submit(): void {
    form.post(storeNote(props.articleId).url, {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
}
</script>

<template>
    <section class="admin-panel">
        <header class="admin-panel__head">
            <div>
                <h2>Notes and activity</h2>
                <p>Talk to the reporter or editor here; they are notified.</p>
            </div>
        </header>
        <div class="admin-panel__body space-y-4">
            <form class="space-y-2" @submit.prevent="submit">
                <Textarea
                    v-model="form.body"
                    rows="2"
                    auto-resize
                    maxlength="2000"
                    placeholder="Write a note…"
                    aria-label="New note"
                    class="w-full"
                    :invalid="!!form.errors.body"
                />
                <p v-if="form.errors.body" class="text-xs text-destructive">
                    {{ form.errors.body }}
                </p>
                <div class="flex justify-end">
                    <Button
                        type="submit"
                        size="small"
                        label="Add note"
                        icon="pi pi-comment"
                        :disabled="!form.body.trim()"
                        :loading="form.processing"
                    />
                </div>
            </form>

            <p v-if="!notes.length" class="text-sm text-muted-foreground">
                Nothing yet. Review requests, feedback and publishing steps
                appear here.
            </p>
            <ol v-else class="space-y-3">
                <li v-for="note in notes" :key="note.id" class="flex gap-2.5">
                    <i
                        :class="events[note.kind]?.icon ?? 'pi pi-circle'"
                        class="mt-0.5 text-xs text-muted-foreground"
                        aria-hidden="true"
                    />
                    <div class="min-w-0 flex-1 text-sm">
                        <p>
                            <span class="font-medium">{{
                                describe(note)
                            }}</span>
                            <span
                                v-if="note.created_at"
                                class="ml-1 text-xs text-muted-foreground"
                                >{{ formatDateTime(note.created_at) }}</span
                            >
                        </p>
                        <p
                            v-if="note.body"
                            class="mt-1 rounded-md bg-muted px-3 py-2 whitespace-pre-line"
                        >
                            {{ note.body }}
                        </p>
                    </div>
                </li>
            </ol>
        </div>
    </section>
</template>
