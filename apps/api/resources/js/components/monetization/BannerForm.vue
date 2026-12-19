<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import Button from 'primevue/button';
import InputNumber from 'primevue/inputnumber';
import InputText from 'primevue/inputtext';
import Select from 'primevue/select';
import ToggleSwitch from 'primevue/toggleswitch';
import FormField from '@/components/content/FormField.vue';
import MediaField from '@/components/media/MediaField.vue';
import ScheduleFields from '@/components/monetization/ScheduleFields.vue';
import { index as bannersIndex } from '@/routes/banners';
import type { BannerFormValues, PlacementOption } from '@/types/monetization';

const props = defineProps<{
    action: { url: string; method: 'post' | 'put' };
    placements: PlacementOption[];
    initial: BannerFormValues;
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
                    ><i class="pi pi-image"
                /></span>
                <div>
                    <h3>Banner</h3>
                    <p>A house banner: your own image and link.</p>
                </div>
            </header>
            <div class="admin-panel__body grid gap-4 md:grid-cols-2">
                <FormField
                    class="md:col-span-2"
                    label="Title"
                    input-id="title"
                    :error="form.errors.title"
                    hint="Internal name; also used as the image's alt text."
                >
                    <InputText
                        id="title"
                        v-model="form.title"
                        class="w-full"
                        :invalid="!!form.errors.title"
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
                    label="Sort order"
                    input-id="sort_order"
                    :error="form.errors.sort_order"
                    hint="Lower numbers show first."
                >
                    <InputNumber
                        v-model="form.sort_order"
                        input-id="sort_order"
                        :min="0"
                        :max="9999"
                        fluid
                    />
                </FormField>
                <FormField
                    class="md:col-span-2"
                    label="Image"
                    :error="form.errors.media_file_id"
                >
                    <MediaField
                        v-model="form.media_file_id"
                        v-model:media="form.media"
                        label="Choose banner image"
                    />
                </FormField>
                <FormField
                    class="md:col-span-2"
                    label="Link"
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
                <label class="flex items-center gap-3 text-sm md:col-span-2">
                    <ToggleSwitch v-model="form.open_in_new_tab" />
                    Open the link in a new tab
                </label>
            </div>
        </section>

        <section class="admin-panel">
            <header class="admin-panel__head">
                <span class="admin-panel__badge"
                    ><i class="pi pi-calendar"
                /></span>
                <div>
                    <h3>Schedule</h3>
                    <p>Shown only while active and in this window.</p>
                </div>
            </header>
            <div class="admin-panel__body">
                <ScheduleFields
                    v-model:is-active="form.is_active"
                    v-model:locale="form.locale"
                    v-model:starts-at="form.starts_at"
                    v-model:ends-at="form.ends_at"
                    :errors="form.errors"
                />
            </div>
            <footer class="admin-panel__footer">
                <Link :href="bannersIndex()">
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
