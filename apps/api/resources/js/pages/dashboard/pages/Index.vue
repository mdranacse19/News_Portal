<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import Button from 'primevue/button';
import Column from 'primevue/column';
import DataTable from 'primevue/datatable';
import Message from 'primevue/message';
import Tag from 'primevue/tag';
import { useConfirm } from 'primevue/useconfirm';
import EmptyState from '@/components/content/EmptyState.vue';
import Heading from '@/components/Heading.vue';
import { hasPermission } from '@/lib/authorization';
import { formatDateTime } from '@/lib/datetime';
import { dashboard } from '@/routes';
import { create, destroy, edit, index } from '@/routes/pages';
import type { Translations } from '@/types/content';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Site Pages', href: index() },
        ],
    },
});

type PageRow = {
    id: number;
    key: string | null;
    translations: Translations<'title' | 'slug'>;
    is_active: boolean;
    show_in_footer: boolean;
    is_placeholder: boolean;
    url: string | null;
    updated_at: string | null;
};

defineProps<{ pages: PageRow[] }>();

const confirm = useConfirm();

function titles(row: PageRow): string[] {
    return Object.values(row.translations)
        .map((t) => t.title)
        .filter((t): t is string => !!t);
}

function remove(row: PageRow): void {
    const legal = row.key === 'privacy' || row.key === 'terms';

    confirm.require({
        header: 'Delete page',
        message: legal
            ? `Delete "${titles(row)[0]}"? Google AdSense and Analytics expect a privacy policy and terms; unpublishing may be safer.`
            : `Delete "${titles(row)[0]}"? Its footer link disappears and old links stop working.`,
        icon: 'pi pi-exclamation-triangle',
        acceptProps: { label: 'Delete', severity: 'danger' },
        rejectProps: { label: 'Cancel', severity: 'secondary', text: true },
        accept: () =>
            router.delete(destroy(row.id).url, { preserveScroll: true }),
    });
}
</script>

<template>
    <Head title="Site Pages" />

    <div class="admin-page">
        <div class="admin-page__header">
            <Heading
                title="Site Pages"
                description="Fixed pages such as About us, Privacy policy and Terms of use. Published pages marked “Footer” are linked at the bottom of every page."
            />
            <Link v-if="hasPermission('page_create')" :href="create()">
                <Button label="New page" icon="pi pi-plus" size="small" />
            </Link>
        </div>

        <Message
            v-if="pages.some((page) => page.is_placeholder)"
            severity="warn"
            :closable="false"
        >
            Pages marked “Starter text” still contain placeholder wording.
            Replace it with your own before you apply for Google AdSense.
        </Message>

        <section class="admin-panel">
            <div class="list-table-shell">
                <DataTable :value="pages" data-key="id">
                    <template #empty>
                        <EmptyState
                            icon="pi-file"
                            title="No pages yet"
                            text="Add About us, Privacy policy and Terms of use so readers (and Google) can find them."
                        />
                    </template>

                    <Column header="Page">
                        <template #body="{ data }">
                            <div class="font-medium">
                                {{ titles(data).join(' / ') || '—' }}
                            </div>
                            <a
                                v-if="data.url && data.is_active"
                                :href="data.url"
                                target="_blank"
                                rel="noopener"
                                class="text-xs text-muted-foreground hover:underline"
                                >{{ data.url }}</a
                            >
                        </template>
                    </Column>
                    <Column header="Shown" class="w-44">
                        <template #body="{ data }">
                            <div class="flex flex-wrap gap-1">
                                <Tag
                                    :value="
                                        data.is_active ? 'Published' : 'Hidden'
                                    "
                                    :severity="
                                        data.is_active ? 'success' : 'warn'
                                    "
                                />
                                <Tag
                                    v-if="data.is_placeholder"
                                    value="Starter text"
                                    severity="warn"
                                />
                                <Tag
                                    v-if="data.show_in_footer && data.is_active"
                                    value="Footer"
                                    severity="secondary"
                                />
                            </div>
                        </template>
                    </Column>
                    <Column header="Last changed" class="w-48">
                        <template #body="{ data }">
                            <span class="text-xs">{{
                                data.updated_at
                                    ? formatDateTime(data.updated_at)
                                    : '—'
                            }}</span>
                        </template>
                    </Column>
                    <Column class="w-28">
                        <template #header
                            ><span class="sr-only">Actions</span></template
                        >
                        <template #body="{ data }">
                            <div class="flex justify-end gap-1">
                                <Link
                                    v-if="hasPermission('page_update')"
                                    :href="edit(data.id)"
                                >
                                    <Button
                                        icon="pi pi-pencil"
                                        size="small"
                                        text
                                        rounded
                                        aria-label="Edit"
                                    />
                                </Link>
                                <Button
                                    v-if="hasPermission('page_delete')"
                                    icon="pi pi-trash"
                                    size="small"
                                    severity="danger"
                                    text
                                    rounded
                                    aria-label="Delete"
                                    @click="remove(data)"
                                />
                            </div>
                        </template>
                    </Column>
                </DataTable>
            </div>
        </section>
    </div>
</template>
