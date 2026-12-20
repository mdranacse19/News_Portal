<script setup lang="ts">
import type { SkeletonKind } from '~/types/api';

/** Placeholder shaped like the page that is opening. */
defineProps<{ kind: SkeletonKind }>();
</script>

<template>
    <div class="container-news py-6" aria-hidden="true">
        <!-- Home: a lead story, a rail of smaller ones, then a grid -->
        <template v-if="kind === 'home'">
            <div class="grid gap-6 lg:grid-cols-[2fr_1fr]">
                <div class="space-y-3">
                    <LoaderBlock class="aspect-[16/9] w-full" />
                    <LoaderBlock class="h-7 w-5/6" />
                    <LoaderBlock class="h-4 w-2/3" />
                </div>
                <div class="space-y-5">
                    <div v-for="n in 4" :key="n" class="flex gap-3">
                        <LoaderBlock class="aspect-[4/3] w-28 shrink-0" />
                        <div class="flex-1 space-y-2">
                            <LoaderBlock class="h-4 w-full" />
                            <LoaderBlock class="h-4 w-3/4" />
                        </div>
                    </div>
                </div>
            </div>
            <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                <div v-for="n in 4" :key="n" class="space-y-2.5">
                    <LoaderBlock class="aspect-[16/9] w-full" />
                    <LoaderBlock class="h-4 w-full" />
                    <LoaderBlock class="h-4 w-2/3" />
                </div>
            </div>
        </template>

        <!-- Article: headline, byline, picture, paragraphs -->
        <div v-else-if="kind === 'article'" class="mx-auto max-w-3xl space-y-4">
            <LoaderBlock class="h-3 w-40" />
            <LoaderBlock class="h-9 w-full" />
            <LoaderBlock class="h-9 w-4/5" />
            <LoaderBlock class="h-4 w-56" />
            <LoaderBlock class="mt-2 aspect-[16/9] w-full" />
            <div class="space-y-3 pt-2">
                <LoaderBlock v-for="n in 7" :key="n" class="h-4" :style="{ width: n % 4 === 0 ? '70%' : '100%' }" />
            </div>
        </div>

        <!-- List: a section title and rows of stories (sections, tags, search, galleries) -->
        <div v-else-if="kind === 'list'" class="space-y-6">
            <LoaderBlock class="h-8 w-56" />
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                <div v-for="n in 6" :key="n" class="space-y-2.5">
                    <LoaderBlock class="aspect-[16/9] w-full" />
                    <LoaderBlock class="h-4 w-full" />
                    <LoaderBlock class="h-4 w-3/4" />
                    <LoaderBlock class="h-3 w-24" />
                </div>
            </div>
        </div>

        <!-- Text: a plain page -->
        <div v-else class="mx-auto max-w-3xl space-y-4">
            <LoaderBlock class="h-9 w-2/3" />
            <div class="space-y-3 pt-2">
                <LoaderBlock v-for="n in 9" :key="n" class="h-4" :style="{ width: n % 4 === 0 ? '60%' : '100%' }" />
            </div>
        </div>
    </div>
</template>
