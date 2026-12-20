<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import Button from 'primevue/button';
import ProgressBar from 'primevue/progressbar';
import { computed, ref } from 'vue';

export type SetupStep = {
    key: string;
    label: string;
    hint: string;
    done: boolean;
    href: string;
};

const props = defineProps<{ steps: SetupStep[] }>();

const page = usePage();
const storageKey = computed(
    () => `getting-started-hidden:${page.props.auth.user?.id ?? 'guest'}`,
);
const hidden = ref(
    typeof window !== 'undefined' &&
        window.localStorage.getItem(storageKey.value) === '1',
);

const doneCount = computed(
    () => props.steps.filter((step) => step.done).length,
);
const visible = computed(
    () =>
        !hidden.value &&
        props.steps.length > 0 &&
        doneCount.value < props.steps.length,
);

function hide(): void {
    window.localStorage.setItem(storageKey.value, '1');
    hidden.value = true;
}
</script>

<template>
    <section v-if="visible" class="admin-panel" data-test="getting-started">
        <header class="admin-panel__head admin-panel__head--split">
            <div class="flex items-center gap-3">
                <span class="admin-panel__badge"><i class="pi pi-flag" /></span>
                <div>
                    <h2>Getting started</h2>
                    <p>
                        {{ doneCount }} of {{ steps.length }} done. Finish these
                        and the public site is ready for readers.
                    </p>
                </div>
            </div>
            <Button
                label="Hide"
                icon="pi pi-eye-slash"
                size="small"
                text
                severity="secondary"
                @click="hide"
            />
        </header>
        <div class="admin-panel__body space-y-3">
            <ProgressBar
                :value="Math.round((doneCount / steps.length) * 100)"
                :show-value="false"
                class="h-1.5!"
            />
            <ol class="grid gap-2 md:grid-cols-2 xl:grid-cols-3">
                <li v-for="step in steps" :key="step.key">
                    <Link
                        :href="step.href"
                        class="flex items-start gap-3 rounded-lg border border-border p-3 transition-colors hover:bg-muted/60"
                    >
                        <i
                            class="pi mt-0.5"
                            :class="
                                step.done
                                    ? 'pi-check-circle text-success'
                                    : 'pi-circle text-muted-foreground'
                            "
                        />
                        <span class="min-w-0">
                            <span
                                class="block text-sm font-medium"
                                :class="{
                                    'text-muted-foreground line-through':
                                        step.done,
                                }"
                                >{{ step.label }}</span
                            >
                            <span class="block text-xs text-muted-foreground">{{
                                step.hint
                            }}</span>
                        </span>
                    </Link>
                </li>
            </ol>
        </div>
    </section>
</template>
