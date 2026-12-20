<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import Tab from 'primevue/tab';
import TabList from 'primevue/tablist';
import TabPanel from 'primevue/tabpanel';
import TabPanels from 'primevue/tabpanels';
import Tabs from 'primevue/tabs';
import Heading from '@/components/Heading.vue';
import AdsenseSettings from '@/components/settings/AdsenseSettings.vue';
import AnalyticsSettings from '@/components/settings/AnalyticsSettings.vue';
import GeneralSettings from '@/components/settings/GeneralSettings.vue';
import SeoSettings from '@/components/settings/SeoSettings.vue';
import SocialSettings from '@/components/settings/SocialSettings.vue';
import { dashboard } from '@/routes';
import { index } from '@/routes/site-settings';
import type { PlacementOption } from '@/types/monetization';
import type { SettingsGroup, SettingsValues } from '@/types/settings';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Site settings', href: index() },
        ],
    },
});

const props = defineProps<{
    groups: SettingsGroup[];
    editable: SettingsGroup[];
    values: Partial<SettingsValues>;
    placements: PlacementOption[];
    pageTypes: string[];
}>();

const labels: Record<SettingsGroup, { label: string; icon: string }> = {
    general: { label: 'General', icon: 'pi pi-cog' },
    social: { label: 'Social', icon: 'pi pi-share-alt' },
    analytics: { label: 'Analytics', icon: 'pi pi-chart-line' },
    adsense: { label: 'AdSense', icon: 'pi pi-google' },
    seo: { label: 'Search and sharing', icon: 'pi pi-search' },
};

function canEdit(group: SettingsGroup): boolean {
    return props.editable.includes(group);
}
</script>

<template>
    <Head title="Site settings" />

    <div class="admin-page">
        <Heading
            title="Site settings"
            description="Contact details, social links, analytics, AdSense, and how the site looks in search and social media."
        />

        <Tabs :value="groups[0]">
            <TabList>
                <Tab v-for="group in groups" :key="group" :value="group">
                    <i :class="labels[group].icon" class="mr-2" />{{
                        labels[group].label
                    }}
                </Tab>
            </TabList>
            <TabPanels class="!px-0">
                <TabPanel v-if="values.general" value="general">
                    <GeneralSettings
                        :initial="values.general"
                        :editable="canEdit('general')"
                    />
                </TabPanel>
                <TabPanel v-if="values.social" value="social">
                    <SocialSettings
                        :initial="values.social"
                        :editable="canEdit('social')"
                    />
                </TabPanel>
                <TabPanel v-if="values.analytics" value="analytics">
                    <AnalyticsSettings
                        :initial="values.analytics"
                        :editable="canEdit('analytics')"
                    />
                </TabPanel>
                <TabPanel v-if="values.adsense" value="adsense">
                    <AdsenseSettings
                        :initial="values.adsense"
                        :editable="canEdit('adsense')"
                        :placements="placements"
                        :page-types="pageTypes"
                    />
                </TabPanel>
                <TabPanel v-if="values.seo" value="seo">
                    <SeoSettings
                        :initial="values.seo"
                        :editable="canEdit('seo')"
                    />
                </TabPanel>
            </TabPanels>
        </Tabs>
    </div>
</template>
