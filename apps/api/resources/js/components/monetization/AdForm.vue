<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import Button from 'primevue/button';
import InputNumber from 'primevue/inputnumber';
import InputText from 'primevue/inputtext';
import Message from 'primevue/message';
import Select from 'primevue/select';
import SelectButton from 'primevue/selectbutton';
import Textarea from 'primevue/textarea';
import FormField from '@/components/content/FormField.vue';
import MediaField from '@/components/media/MediaField.vue';
import ScheduleFields from '@/components/monetization/ScheduleFields.vue';
import { index as adsIndex } from '@/routes/advertisements';
import type { Option } from '@/types/content';
import type { AdFormValues, PlacementOption } from '@/types/monetization';

const props = defineProps<{
    action: { url: string; method: 'post' | 'put' };
    placements: PlacementOption[];
    types: Option<string>[];
    devices: Option<string>[];
    initial: AdFormValues;
    submitLabel: string;
}>();

const urlPlaceholder = 'https://';

const form = useForm({
    ...props.initial,
    starts_at: props.initial.starts_at
        ? new Date(props.initial.starts_at)
        : null,
    ends_at: props.initial.ends_at ? new Date(props.initial.ends_at) : null,
});

function submit(): void {
    form.transform(({ media: _media, starts_at, ends_at, ...data }) => ({
        ...data,
        starts_at: starts_at?.toISOString() ?? null,
        ends_at: ends_at?.toISOString() ?? null,
    })).submit(props.action.method, props.action.url, { preserveScroll: true });
}
</script>

<template>
    <form class="grid gap-4 lg:grid-cols-3" @submit.prevent="submit">
        <section class="admin-panel lg:col-span-2">
            <header class="admin-panel__head">
                <span class="admin-panel__badge"
                    ><i class="pi pi-megaphone"
                /></span>
                <div>
                    <h2>Advertisement</h2>
                    <p>Where it shows and what it renders.</p>
                </div>
            </header>
            <div class="admin-panel__body grid gap-4 md:grid-cols-2">
                <FormField
                    class="md:col-span-2"
                    label="Name"
                    input-id="name"
                    :error="form.errors.name"
                    hint="Internal name, e.g. the advertiser and campaign."
                >
                    <InputText
                        id="name"
                        v-model="form.name"
                        class="w-full"
                        :invalid="!!form.errors.name"
                    />
                </FormField>
                <FormField
                    label="Placement"
                    input-id="placement"
                    :error="form.errors.placement"
                >
                    <Select
                        v-model="form.placement"
                        input-id="placement"
                        :options="placements"
                        option-label="label"
                        option-value="value"
                        placeholder="Choose placement"
                        class="w-full"
                        :invalid="!!form.errors.placement"
                    />
                </FormField>
                <FormField
                    label="Priority"
                    input-id="priority"
                    :error="form.errors.priority"
                    hint="When several ads share a placement, the highest wins."
                >
                    <InputNumber
                        v-model="form.priority"
                        input-id="priority"
                        :min="0"
                        :max="100"
                        fluid
                    />
                </FormField>
                <FormField
                    class="md:col-span-2"
                    label="Type"
                    :error="form.errors.type"
                >
                    <SelectButton
                        v-model="form.type"
                        :options="types"
                        option-label="label"
                        option-value="value"
                        :allow-empty="false"
                    />
                </FormField>

                <template v-if="form.type === 'image'">
                    <FormField
                        class="md:col-span-2"
                        label="Creative"
                        :error="form.errors.media_file_id"
                    >
                        <MediaField
                            v-model="form.media_file_id"
                            v-model:media="form.media"
                            label="Choose ad image"
                        />
                    </FormField>
                    <FormField
                        class="md:col-span-2"
                        label="Click-through link"
                        input-id="link_url"
                        :error="form.errors.link_url"
                    >
                        <InputText
                            id="link_url"
                            v-model="form.link_url"
                            type="url"
                            class="w-full"
                            :placeholder="urlPlaceholder"
                        />
                    </FormField>
                </template>

                <FormField
                    v-else-if="form.type === 'html'"
                    class="md:col-span-2"
                    label="HTML / script code"
                    input-id="html_code"
                    :error="form.errors.html_code"
                    hint="Rendered inside a sandboxed frame, so it cannot touch the page."
                >
                    <Textarea
                        id="html_code"
                        v-model="form.html_code"
                        rows="10"
                        class="w-full font-mono text-xs"
                        spellcheck="false"
                    />
                </FormField>

                <template v-else>
                    <FormField
                        class="md:col-span-2"
                        label="AdSense slot ID"
                        input-id="adsense_slot"
                        :error="form.errors.adsense_slot"
                        hint="The data-ad-slot number of the ad unit."
                    >
                        <InputText
                            id="adsense_slot"
                            v-model="form.adsense_slot"
                            inputmode="numeric"
                            class="w-full"
                        />
                    </FormField>
                    <Message
                        class="md:col-span-2"
                        severity="info"
                        size="small"
                        variant="simple"
                    >
                        Uses the publisher ID from Settings → AdSense.
                    </Message>
                </template>
            </div>
        </section>

        <section class="admin-panel">
            <header class="admin-panel__head">
                <span class="admin-panel__badge"
                    ><i class="pi pi-calendar"
                /></span>
                <div>
                    <h2>Targeting</h2>
                    <p>Device, language and flight dates.</p>
                </div>
            </header>
            <div class="admin-panel__body space-y-4">
                <FormField
                    label="Device"
                    input-id="device"
                    :error="form.errors.device"
                >
                    <Select
                        v-model="form.device"
                        input-id="device"
                        :options="devices"
                        option-label="label"
                        option-value="value"
                        class="w-full"
                    />
                </FormField>
                <ScheduleFields
                    v-model:is-active="form.is_active"
                    v-model:locale="form.locale"
                    v-model:starts-at="form.starts_at"
                    v-model:ends-at="form.ends_at"
                    :errors="form.errors"
                />
            </div>
            <footer class="admin-panel__footer">
                <Link :href="adsIndex()">
                    <Button
                        type="button"
                        label="Cancel"
                        severity="secondary"
                        text
                    />
                </Link>
                <Button
                    type="submit"
                    :label="submitLabel"
                    icon="pi pi-check"
                    :loading="form.processing"
                />
            </footer>
        </section>
    </form>
</template>
