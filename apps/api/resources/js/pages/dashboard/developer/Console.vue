<script setup lang="ts">
import ActivityTab from '@/components/developer/ActivityTab.vue';
import ArtisanTab from '@/components/developer/ArtisanTab.vue';
import BackupsTab from '@/components/developer/BackupsTab.vue';
import DatabaseTab from '@/components/developer/DatabaseTab.vue';
import LogsTab from '@/components/developer/LogsTab.vue';
import OverviewTab from '@/components/developer/OverviewTab.vue';
import SqlTab from '@/components/developer/SqlTab.vue';
import Heading from '@/components/Heading.vue';
import { useI18n } from '@/composables/useI18n';
import type { ConsoleTools } from '@/lib/developerApi';
import { dashboard } from '@/routes';
import { index as consoleIndex } from '@/routes/developer';
import { Head } from '@inertiajs/vue3';
import Message from 'primevue/message';
import Tab from 'primevue/tab';
import TabList from 'primevue/tablist';
import TabPanel from 'primevue/tabpanel';
import TabPanels from 'primevue/tabpanels';
import Tabs from 'primevue/tabs';
import { onMounted, ref, watch } from 'vue';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Developer Console', href: consoleIndex() },
        ],
    },
});

const props = defineProps<{
    environment: string;
    isProduction: boolean;
    tools: ConsoleTools;
}>();

const { t } = useI18n();

const TABS = [
    'overview',
    'sql',
    'artisan',
    'database',
    'backups',
    'logs',
    'activity',
] as const;
const active = ref<string>('overview');

// Tabs mount lazily, then stay mounted so results survive tab switches.
const visited = ref<Set<string>>(new Set(['overview']));

onMounted(() => {
    const hash = window.location.hash.replace('#', '');
    if ((TABS as readonly string[]).includes(hash)) {
        active.value = hash;
    }
});

watch(active, (tab) => {
    visited.value.add(tab);
    history.replaceState(null, '', `#${tab}`);
});
</script>

<template>
    <Head :title="t('navigation.developer_console')" />

    <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto p-4 md:p-6">
        <Heading
            :title="t('navigation.developer_console')"
            description="SQL, Artisan, database dumps, backups, logs and the audit trail. Every action is recorded."
        />

        <Message v-if="props.isProduction" severity="warn" :closable="false">
            {{
                t(
                    'You are on PRODUCTION (:env). Queries and commands run against live data and are recorded in the activity log.',
                    { env: props.environment },
                )
            }}
        </Message>

        <Tabs v-model:value="active" scrollable>
            <TabList>
                <Tab value="overview"
                    ><i class="pi pi-chart-bar mr-2" />{{ t('Overview') }}</Tab
                >
                <Tab value="sql"
                    ><i class="pi pi-database mr-2" />{{ t('Raw SQL') }}</Tab
                >
                <Tab value="artisan"
                    ><i class="pi pi-code mr-2" />{{ t('Artisan') }}</Tab
                >
                <Tab value="database"
                    ><i class="pi pi-upload mr-2" />{{ t('Database') }}</Tab
                >
                <Tab value="backups"
                    ><i class="pi pi-box mr-2" />{{ t('Backups') }}</Tab
                >
                <Tab value="logs"
                    ><i class="pi pi-file mr-2" />{{ t('Logs') }}</Tab
                >
                <Tab value="activity"
                    ><i class="pi pi-history mr-2" />{{ t('Activity') }}</Tab
                >
            </TabList>
            <TabPanels class="px-0!">
                <TabPanel value="overview"
                    ><OverviewTab v-if="visited.has('overview')"
                /></TabPanel>
                <TabPanel value="sql"
                    ><SqlTab v-if="visited.has('sql')" :tools="props.tools"
                /></TabPanel>
                <TabPanel value="artisan"
                    ><ArtisanTab v-if="visited.has('artisan')"
                /></TabPanel>
                <TabPanel value="database"
                    ><DatabaseTab
                        v-if="visited.has('database')"
                        :tools="props.tools"
                /></TabPanel>
                <TabPanel value="backups"
                    ><BackupsTab
                        v-if="visited.has('backups')"
                        :tools="props.tools"
                /></TabPanel>
                <TabPanel value="logs"
                    ><LogsTab v-if="visited.has('logs')"
                /></TabPanel>
                <TabPanel value="activity"
                    ><ActivityTab v-if="visited.has('activity')"
                /></TabPanel>
            </TabPanels>
        </Tabs>
    </div>
</template>
