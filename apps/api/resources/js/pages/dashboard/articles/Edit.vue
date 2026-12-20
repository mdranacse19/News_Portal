<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import Button from 'primevue/button';
import Dialog from 'primevue/dialog';
import Textarea from 'primevue/textarea';
import { useConfirm } from 'primevue/useconfirm';
import { ref } from 'vue';
import ArticleForm from '@/components/articles/ArticleForm.vue';
import type {
    ArticleFormValues,
    Revision,
} from '@/components/articles/ArticleForm.vue';
import StoryNotes from '@/components/articles/StoryNotes.vue';
import type { StoryNote } from '@/components/articles/StoryNotes.vue';
import Heading from '@/components/Heading.vue';
import { formatDateTime } from '@/lib/datetime';
import { dashboard } from '@/routes';
import { edit, index, update } from '@/routes/articles';
import { apply, discard } from '@/routes/articles/pending';
import type { Option, StatusOption } from '@/types/content';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Articles', href: index() },
            { title: 'Edit article', href: index() },
        ],
    },
});

const props = defineProps<{
    article: ArticleFormValues & {
        id: number;
        published_at: string | null;
        updated_at: string | null;
        reading_time: number;
        view_count: number;
        creator: string | null;
        can_delete: boolean;
    };
    revisions: Revision[];
    notes: StoryNote[];
    pending: {
        user: string | null;
        mine: boolean;
        updated_at: string | null;
        showing: boolean;
    } | null;
    statuses: StatusOption[];
    categories: Option[];
    authors: Option[];
    can: {
        publish: boolean;
        feature: boolean;
        breaking: boolean;
        create_tags: boolean;
        upload_media: boolean;
    };
}>();

const confirm = useConfirm();
const discardOpen = ref(false);
const discardNote = ref('');
const busy = ref(false);

function headline(): string {
    return (
        Object.values(props.article.translations).find((t) => t.title)?.title ??
        `Article #${props.article.id}`
    );
}

function when(): string {
    return props.pending?.updated_at
        ? formatDateTime(props.pending.updated_at)
        : '';
}

function approve(): void {
    confirm.require({
        header: 'Approve the suggested changes?',
        message:
            'They replace the current version and readers see them within a few minutes. The previous version stays in History.',
        icon: 'pi pi-check-circle',
        acceptProps: { label: 'Approve and publish' },
        rejectProps: { label: 'Cancel', severity: 'secondary', text: true },
        accept: () => router.post(apply(props.article.id).url),
    });
}

function withdraw(): void {
    if (props.pending?.mine && !props.can.publish) {
        confirm.require({
            header: 'Withdraw your changes?',
            message:
                'Your suggested changes are deleted. The live story stays as it is.',
            icon: 'pi pi-exclamation-triangle',
            acceptProps: { label: 'Withdraw', severity: 'danger' },
            rejectProps: { label: 'Cancel', severity: 'secondary', text: true },
            accept: () => router.delete(discard(props.article.id).url),
        });

        return;
    }

    discardOpen.value = true;
}

function confirmDiscard(): void {
    router.delete(discard(props.article.id).url, {
        data: { note: discardNote.value || null },
        onStart: () => (busy.value = true),
        onFinish: () => {
            busy.value = false;
            discardOpen.value = false;
            discardNote.value = '';
        },
    });
}
</script>

<template>
    <Head :title="headline()" />

    <div class="admin-page">
        <Heading :title="headline()" />

        <div
            v-if="pending"
            class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-info/30 bg-info-soft px-4 py-3 text-sm"
            role="status"
        >
            <div class="flex items-start gap-2.5">
                <i class="pi pi-pencil mt-0.5 text-info" aria-hidden="true" />
                <p v-if="pending.mine && !can.publish">
                    <span class="font-semibold"
                        >Your changes are waiting for an editor.</span
                    >
                    You sent them {{ when() }}. Readers keep seeing the current
                    version until they are approved. Saving again updates your
                    suggestion.
                </p>
                <p v-else-if="!can.publish">
                    <span class="font-semibold"
                        >{{ pending.user ?? 'Someone' }} suggested changes
                        {{ when() }}.</span
                    >
                    You are seeing their version; saving replaces it with yours.
                </p>
                <p v-else-if="pending.showing">
                    <span class="font-semibold"
                        >You are looking at {{ pending.user ?? 'a' }}’s
                        suggested changes.</span
                    >
                    Adjust them if needed, then
                    <strong>Approve and save</strong>
                    to put them live, or discard them.
                </p>
                <p v-else>
                    <span class="font-semibold"
                        >{{ pending.user ?? 'Someone' }} suggested changes
                        {{ when() }}.</span
                    >
                    Readers still see the version below until you approve them.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <template v-if="can.publish && !pending.showing">
                    <Link
                        :href="edit(article.id, { query: { proposed: 1 } }).url"
                    >
                        <Button
                            size="small"
                            label="Review changes"
                            icon="pi pi-eye"
                            severity="secondary"
                            outlined
                        />
                    </Link>
                    <Button
                        size="small"
                        label="Approve and publish"
                        icon="pi pi-check"
                        @click="approve"
                    />
                </template>
                <Link
                    v-if="can.publish && pending.showing"
                    :href="edit(article.id).url"
                >
                    <Button
                        size="small"
                        label="Back to live version"
                        severity="secondary"
                        outlined
                    />
                </Link>
                <Button
                    v-if="can.publish || pending.mine"
                    size="small"
                    :label="
                        pending.mine && !can.publish
                            ? 'Withdraw changes'
                            : 'Discard'
                    "
                    severity="danger"
                    text
                    @click="withdraw"
                />
            </div>
        </div>

        <!-- Remount after each save so the form shows the stored (sanitised) version. -->
        <ArticleForm
            :key="`${article.updated_at ?? article.id}-${pending?.showing ?? false}`"
            :action="update(article.id)"
            :initial="article"
            :article="article"
            :revisions="revisions"
            :statuses="statuses"
            :categories="categories"
            :authors="authors"
            :can="can"
            :apply-pending="!!pending?.showing && can.publish"
        >
            <template #sidebar>
                <StoryNotes :article-id="article.id" :notes="notes" />
            </template>
        </ArticleForm>
    </div>

    <Dialog
        v-model:visible="discardOpen"
        modal
        header="Discard the suggested changes?"
        :style="{ width: '32rem' }"
    >
        <p class="mb-3 text-sm text-muted-foreground">
            The live story stays as it is.
            {{ pending?.user ?? 'The author' }} is told, with your note if you
            add one.
        </p>
        <Textarea
            v-model="discardNote"
            rows="3"
            auto-resize
            maxlength="2000"
            placeholder="Why are these changes not used? (optional)"
            aria-label="Note to the author"
            class="w-full"
        />
        <template #footer>
            <Button
                label="Cancel"
                severity="secondary"
                text
                @click="discardOpen = false"
            />
            <Button
                label="Discard changes"
                severity="danger"
                :loading="busy"
                @click="confirmDiscard"
            />
        </template>
    </Dialog>
</template>
