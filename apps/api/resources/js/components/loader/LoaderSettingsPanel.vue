<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import Button from 'primevue/button';
import ToggleSwitch from 'primevue/toggleswitch';
import LoaderSpinner from '@/components/loader/LoaderSpinner.vue';
import { Skeleton } from '@/components/ui/skeleton';
import { useFormGuard } from '@/composables/useUnsavedChanges';
import { clone } from '@/lib/utils';
import appearanceRoutes from '@/routes/appearance';
import type { LoaderMode, SpinnerStyle } from '@/types/content';

type LoaderValues = {
    public_mode: LoaderMode;
    public_top_bar: boolean;
    admin_mode: LoaderMode;
    admin_top_bar: boolean;
    spinner_style: SpinnerStyle;
};

const props = defineProps<{ values: LoaderValues; editable: boolean }>();

const form = useForm(clone(props.values));

const modes: { value: LoaderMode; label: string; text: string }[] = [
    {
        value: 'both',
        label: 'Skeleton + spinner',
        text: 'Placeholders while a page or list loads, a spinner for saving and other actions. Recommended.',
    },
    {
        value: 'skeleton',
        label: 'Skeleton only',
        text: 'Grey placeholders shaped like the page. Buttons just show their label while they work.',
    },
    {
        value: 'spinner',
        label: 'Spinner only',
        text: 'One spinner for everything. Simple and light.',
    },
];

const spinners: { value: SpinnerStyle; label: string }[] = [
    { value: 'ring', label: 'Ring' },
    { value: 'dots', label: 'Dots' },
    { value: 'pulse', label: 'Pulse' },
];

function save(): void {
    form.put(appearanceRoutes.update('loader').url, { preserveScroll: true });
}

useFormGuard(form);
</script>

<template>
    <form class="admin-panel space-y-5" @submit.prevent="save">
        <header class="admin-panel__head">
            <div>
                <h2>Loading style</h2>
                <p>
                    What people see while something loads. Choose it separately
                    for the public website and for this admin panel. Quick loads
                    show nothing, so there is no flicker.
                </p>
            </div>
        </header>

        <div class="admin-panel__body space-y-7">
            <section
                v-for="area in [
                    {
                        id: 'public',
                        title: 'Public website',
                        note: 'What readers see when they open a story, a section or a search.',
                    },
                    {
                        id: 'admin',
                        title: 'Admin panel',
                        note: 'What your team sees when opening pages and saving.',
                    },
                ] as const"
                :key="area.id"
                class="space-y-3"
            >
                <div>
                    <h3 class="text-sm font-semibold">{{ area.title }}</h3>
                    <p class="text-xs text-muted-foreground">{{ area.note }}</p>
                </div>

                <div class="grid gap-3 sm:grid-cols-3" role="radiogroup">
                    <label
                        v-for="mode in modes"
                        :key="mode.value"
                        class="flex cursor-pointer flex-col gap-2.5 rounded-lg border p-3 text-xs transition has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-ring"
                        :class="
                            form[`${area.id}_mode`] === mode.value
                                ? 'border-primary bg-primary/5'
                                : 'border-border hover:bg-muted/50'
                        "
                    >
                        <input
                            v-model="form[`${area.id}_mode`]"
                            type="radio"
                            class="sr-only"
                            :name="`${area.id}_mode`"
                            :value="mode.value"
                            :disabled="!editable"
                        />

                        <div
                            class="flex h-16 items-center gap-3 rounded-md border border-border bg-background p-2.5"
                            aria-hidden="true"
                        >
                            <template v-if="mode.value !== 'spinner'">
                                <div class="min-w-0 flex-1 space-y-1.5">
                                    <Skeleton class="h-2.5 w-3/4" />
                                    <Skeleton class="h-2 w-full" />
                                    <Skeleton class="h-2 w-2/3" />
                                </div>
                            </template>
                            <LoaderSpinner
                                v-if="mode.value !== 'skeleton'"
                                :variant="form.spinner_style"
                                size="md"
                                class="mx-auto text-primary"
                            />
                        </div>

                        <span class="font-semibold">{{ mode.label }}</span>
                        <span class="text-muted-foreground">{{
                            mode.text
                        }}</span>
                    </label>
                </div>

                <label
                    class="flex items-center gap-2.5 rounded-lg border border-border p-3 text-xs font-medium"
                >
                    <ToggleSwitch
                        v-model="form[`${area.id}_top_bar`]"
                        :disabled="!editable"
                    />
                    <span
                        >Show the thin progress bar at the top of the page</span
                    >
                </label>
                <p
                    v-if="form.errors[`${area.id}_mode`]"
                    class="text-xs text-destructive"
                >
                    {{ form.errors[`${area.id}_mode`] }}
                </p>
            </section>

            <section class="space-y-3">
                <div>
                    <h3 class="text-sm font-semibold">Spinner style</h3>
                    <p class="text-xs text-muted-foreground">
                        Used wherever a spinner is shown, on the website and in
                        the admin.
                    </p>
                </div>

                <div class="grid gap-3 sm:grid-cols-3" role="radiogroup">
                    <label
                        v-for="spinner in spinners"
                        :key="spinner.value"
                        class="flex cursor-pointer items-center gap-3 rounded-lg border p-3 text-xs font-semibold transition has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-ring"
                        :class="
                            form.spinner_style === spinner.value
                                ? 'border-primary bg-primary/5'
                                : 'border-border hover:bg-muted/50'
                        "
                    >
                        <input
                            v-model="form.spinner_style"
                            type="radio"
                            class="sr-only"
                            name="spinner_style"
                            :value="spinner.value"
                            :disabled="!editable"
                        />
                        <LoaderSpinner
                            :variant="spinner.value"
                            size="md"
                            class="text-primary"
                            :label="spinner.label"
                        />
                        <span>{{ spinner.label }}</span>
                    </label>
                </div>
                <p
                    v-if="form.errors.spinner_style"
                    class="text-xs text-destructive"
                >
                    {{ form.errors.spinner_style }}
                </p>
            </section>
        </div>

        <footer v-if="editable" class="admin-panel__footer">
            <Button
                type="submit"
                label="Save loading style"
                icon="pi pi-check"
                :loading="form.processing"
            />
        </footer>
    </form>
</template>
