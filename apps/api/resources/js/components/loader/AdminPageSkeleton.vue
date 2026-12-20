<script setup lang="ts">
import { Skeleton } from '@/components/ui/skeleton';

/** Stand-in for any admin page: a heading, a toolbar and a table of rows. */
withDefaults(defineProps<{ rows?: number }>(), { rows: 8 });
</script>

<template>
    <div class="admin-page" aria-hidden="true">
        <div class="flex items-start justify-between gap-4">
            <div class="space-y-2">
                <Skeleton class="h-7 w-56" />
                <Skeleton class="h-4 w-80 max-w-full" />
            </div>
            <Skeleton class="h-9 w-32" />
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <Skeleton class="h-9 w-64 max-w-full" />
            <Skeleton class="h-9 w-32" />
            <Skeleton class="h-9 w-32" />
        </div>

        <div class="overflow-hidden rounded-xl border border-border bg-card">
            <div
                class="flex items-center gap-4 border-b border-border px-4 py-3"
            >
                <Skeleton class="h-4 w-4" />
                <Skeleton class="h-4 w-1/3" />
                <Skeleton class="ms-auto h-4 w-24" />
                <Skeleton class="hidden h-4 w-20 sm:block" />
            </div>
            <div
                v-for="row in rows"
                :key="row"
                class="flex items-center gap-4 border-b border-border px-4 py-3.5 last:border-b-0"
            >
                <Skeleton class="size-4" />
                <div class="min-w-0 flex-1 space-y-2">
                    <Skeleton
                        class="h-4"
                        :style="{ width: `${70 - (row % 4) * 9}%` }"
                    />
                    <Skeleton class="h-3 w-1/4" />
                </div>
                <Skeleton class="hidden h-6 w-20 rounded-full sm:block" />
                <Skeleton class="h-4 w-16" />
            </div>
        </div>
    </div>
</template>
