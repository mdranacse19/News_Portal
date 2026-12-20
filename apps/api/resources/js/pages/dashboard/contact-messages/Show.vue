<script setup lang="ts">
import { formatDateTime } from '@/lib/datetime';
import { Head, Link, router } from '@inertiajs/vue3';
import Button from 'primevue/button';
import Select from 'primevue/select';
import { useConfirm } from 'primevue/useconfirm';
import { computed } from 'vue';
import ContactStatusTag from '@/components/engagement/ContactStatusTag.vue';
import type { ContactStatus } from '@/components/engagement/ContactStatusTag.vue';
import Heading from '@/components/Heading.vue';
import { hasPermission } from '@/lib/authorization';
import { dashboard } from '@/routes';
import { destroy, index, update } from '@/routes/contact-messages';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Contact messages', href: index() },
            { title: 'Message', href: index() },
        ],
    },
});

const props = defineProps<{
    message: {
        id: number;
        name: string;
        email: string;
        phone: string | null;
        subject: string | null;
        message: string;
        locale: string | null;
        status: ContactStatus;
        ip: string | null;
        user_agent: string | null;
        created_at: string | null;
        read_at: string | null;
        handler: string | null;
    };
    statuses: ContactStatus[];
}>();

const confirm = useConfirm();

const statusOptions = computed(() =>
    props.statuses.map((value) => ({
        value,
        label: value.charAt(0).toUpperCase() + value.slice(1),
    })),
);

const replyHref = computed(() => {
    const subject = encodeURIComponent(
        `Re: ${props.message.subject ?? 'Your message'}`,
    );

    return `mailto:${props.message.email}?subject=${subject}`;
});

function setStatus(status: ContactStatus): void {
    router.put(
        update(props.message.id).url,
        { status },
        { preserveScroll: true },
    );
}

function remove(): void {
    confirm.require({
        header: 'Delete message',
        message: `Delete the message from ${props.message.name}? This can't be undone.`,
        icon: 'pi pi-exclamation-triangle',
        acceptProps: { label: 'Delete', severity: 'danger' },
        rejectProps: { label: 'Cancel', severity: 'secondary', text: true },
        accept: () => router.delete(destroy(props.message.id).url),
    });
}

function when(iso: string | null): string {
    return iso ? formatDateTime(iso) : '—';
}
</script>

<template>
    <Head :title="message.subject ?? 'Message'" />

    <div class="admin-page">
        <div class="admin-page__header">
            <Heading
                :title="message.subject ?? '(no subject)'"
                :description="`From ${message.name} · ${when(message.created_at)}`"
            />
            <Link :href="index()">
                <Button
                    label="Back to inbox"
                    icon="pi pi-arrow-left"
                    severity="secondary"
                    size="small"
                    text
                />
            </Link>
        </div>

        <div class="grid gap-4 lg:grid-cols-3">
            <section class="admin-panel lg:col-span-2">
                <div
                    class="admin-panel__body text-sm leading-relaxed whitespace-pre-line"
                    :lang="message.locale ?? undefined"
                >
                    {{ message.message }}
                </div>
                <footer class="admin-panel__footer flex-wrap">
                    <p
                        class="mr-auto text-xs text-muted-foreground"
                        v-if="hasPermission('contact_message_update')"
                    >
                        Opens your email app. After you send the reply, mark the
                        message as replied.
                    </p>
                    <a :href="replyHref">
                        <Button
                            label="Reply by email"
                            icon="pi pi-reply"
                            size="small"
                            severity="secondary"
                            outlined
                        />
                    </a>
                    <Button
                        v-if="
                            hasPermission('contact_message_update') &&
                            message.status !== 'replied'
                        "
                        label="Mark as replied"
                        icon="pi pi-check"
                        size="small"
                        @click="setStatus('replied')"
                    />
                </footer>
            </section>

            <section class="admin-panel self-start">
                <header class="admin-panel__head">
                    <span class="admin-panel__badge"
                        ><i class="pi pi-user"
                    /></span>
                    <div>
                        <h2>{{ message.name }}</h2>
                        <p>
                            <ContactStatusTag :status="message.status" />
                        </p>
                    </div>
                </header>
                <dl class="admin-panel__body grid gap-3 text-sm">
                    <div>
                        <dt class="text-xs text-muted-foreground">Email</dt>
                        <dd>
                            <a
                                :href="`mailto:${message.email}`"
                                class="underline"
                                >{{ message.email }}</a
                            >
                        </dd>
                    </div>
                    <div v-if="message.phone">
                        <dt class="text-xs text-muted-foreground">Phone</dt>
                        <dd>{{ message.phone }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted-foreground">Language</dt>
                        <dd>{{ message.locale?.toUpperCase() ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted-foreground">
                            Handled by
                        </dt>
                        <dd>
                            {{ message.handler ?? '—' }}
                            <span
                                v-if="message.read_at"
                                class="text-xs text-muted-foreground"
                                >· read {{ when(message.read_at) }}</span
                            >
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted-foreground">Sender</dt>
                        <dd class="text-xs break-all text-muted-foreground">
                            {{ message.ip ?? '—' }}<br />{{
                                message.user_agent ?? ''
                            }}
                        </dd>
                    </div>
                    <div v-if="hasPermission('contact_message_update')">
                        <dt class="mb-1 text-xs text-muted-foreground">
                            Status
                        </dt>
                        <dd>
                            <Select
                                :model-value="message.status"
                                :options="statusOptions"
                                option-label="label"
                                option-value="value"
                                size="small"
                                class="w-full"
                                aria-label="Status"
                                @update:model-value="setStatus($event)"
                            />
                        </dd>
                    </div>
                </dl>
                <footer
                    v-if="hasPermission('contact_message_delete')"
                    class="admin-panel__footer"
                >
                    <Button
                        label="Delete"
                        icon="pi pi-trash"
                        severity="danger"
                        size="small"
                        text
                        @click="remove"
                    />
                </footer>
            </section>
        </div>
    </div>
</template>
