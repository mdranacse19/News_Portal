<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { AlertTriangle, Info, OctagonAlert } from '@lucide/vue';

export type SystemAlert = {
    id: string;
    level: 'error' | 'warn' | 'info';
    title: string;
    detail: string;
    action: { label: string; href: string } | null;
};

defineProps<{ alerts: SystemAlert[] }>();

const tone: Record<SystemAlert['level'], string> = {
    error: 'border-destructive/40 bg-destructive/10 text-destructive',
    warn: 'border-warning/40 bg-warning-soft text-warning',
    info: 'border-info/30 bg-info-soft text-info',
};

const icon = { error: OctagonAlert, warn: AlertTriangle, info: Info };
</script>

<template>
    <section
        v-if="alerts.length"
        aria-label="Things that need attention"
        class="space-y-2"
    >
        <div
            v-for="alert in alerts"
            :key="alert.id"
            :role="alert.level === 'error' ? 'alert' : 'status'"
            class="flex flex-wrap items-start gap-3 rounded-lg border px-4 py-3"
            :class="tone[alert.level]"
        >
            <component
                :is="icon[alert.level]"
                class="mt-0.5 size-4 shrink-0"
                aria-hidden="true"
            />
            <div class="min-w-0 flex-1">
                <p class="text-sm font-semibold">{{ alert.title }}</p>
                <p class="text-xs text-foreground/80">{{ alert.detail }}</p>
            </div>
            <Link
                v-if="alert.action"
                :href="alert.action.href"
                class="shrink-0 self-center rounded-md border border-current/30 px-2.5 py-1 text-xs font-semibold transition hover:bg-current/10"
            >
                {{ alert.action.label }}
            </Link>
        </div>
    </section>
</template>
