<script setup lang="ts">
const { t } = useI18n();
const year = new Date().getFullYear();
</script>

<template>
    <footer class="mt-16 border-t border-rule bg-ink text-white/80">
        <div
            class="container-news flex flex-col gap-2 py-8 text-sm md:flex-row md:justify-between"
        >
            <span class="font-semibold text-white">{{ t('site.name') }}</span>
            <span>© {{ year }} {{ t('site.name') }} · {{ t('footer.rights') }}</span>
        </div>
    </footer>
</template>
