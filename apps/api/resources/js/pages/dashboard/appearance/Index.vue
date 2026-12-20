<script setup lang="ts">
import { useFormGuard } from '@/composables/useUnsavedChanges';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { Eye, LayoutTemplate, Palette, Plus, Trash2 } from '@lucide/vue';
import Button from 'primevue/button';
import InputText from 'primevue/inputtext';
import Select from 'primevue/select';
import SelectButton from 'primevue/selectbutton';
import Tab from 'primevue/tab';
import TabList from 'primevue/tablist';
import TabPanel from 'primevue/tabpanel';
import TabPanels from 'primevue/tabpanels';
import Tabs from 'primevue/tabs';
import Textarea from 'primevue/textarea';
import ToggleSwitch from 'primevue/toggleswitch';
import { computed, ref } from 'vue';
import FormField from '@/components/content/FormField.vue';
import Heading from '@/components/Heading.vue';
import LoaderSettingsPanel from '@/components/loader/LoaderSettingsPanel.vue';
import MediaField from '@/components/media/MediaField.vue';
import { clone } from '@/lib/utils';
import { dashboard } from '@/routes';
import appearanceRoutes from '@/routes/appearance';
import { index as homepageIndex } from '@/routes/homepage';
import type {
    LoaderMode,
    MediaItem,
    Option,
    PreviewText,
    SpinnerStyle,
} from '@/types/content';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Appearance Studio', href: appearanceRoutes.index() },
        ],
    },
});

type CustomLinkItem = {
    url: string;
    new_tab: boolean;
    label: Record<string, string | null>;
};

type ThemeValues = {
    brand_color: string;
    brand_dark_color: string;
    brand_tint_color: string;
    footer_bg_color: string;
    logo_light_id: number | null;
    logo_light: MediaItem | null;
    logo_dark_id: number | null;
    logo_dark: MediaItem | null;
    favicon_id: number | null;
    favicon: MediaItem | null;
    site_name: Record<string, string | null>;
    tagline: Record<string, string | null>;
};

type NavigationValues = {
    masthead_layout: 'standard' | 'centered';
    sticky_nav: boolean;
    show_date_bar: boolean;
    show_trending_bar: boolean;
    header_links: CustomLinkItem[];
    footer_about: Record<string, string | null>;
    footer_copyright: Record<string, string | null>;
    footer_links: CustomLinkItem[];
};

type HomepageValues = {
    hero_layout: 'split' | 'magazine' | 'slider' | 'bento';
    pinned_lead_article_id: number | null;
    show_latest: boolean;
    show_popular: boolean;
    show_trending_strip: boolean;
};

type LoaderValues = {
    public_mode: LoaderMode;
    public_top_bar: boolean;
    admin_mode: LoaderMode;
    admin_top_bar: boolean;
    spinner_style: SpinnerStyle;
};

type ColorPreset = {
    key: string;
    label: string;
    brand: string;
    dark: string;
    tint: string;
};

const props = defineProps<{
    values: {
        theme: ThemeValues;
        navigation: NavigationValues;
        homepage: HomepageValues;
        loader: LoaderValues;
    };
    presets: ColorPreset[];
    featuredArticles: Option[];
    menuCategories: { id: number; name: string; color: string | null }[];
    previewText: PreviewText;
    editable: boolean;
}>();

const page = usePage();
const locales = computed(() => page.props.content.locales);
const localeNames = computed(() => page.props.content.localeNames);
const previewLang = ref<string>(page.props.content.defaultLocale);
const languageSwitchPreview = computed(() =>
    page.props.content.languages
        .filter((language) => language.status === 'active')
        .map((language) =>
            language.code === previewLang.value
                ? language.name
                : language.code.toUpperCase(),
        )
        .join(' / '),
);

const themeForm = useForm(clone(props.values.theme));
const navForm = useForm(clone(props.values.navigation));
const homeForm = useForm(clone(props.values.homepage));

const mastheadOptions = [
    { label: 'Standard Left Masthead', value: 'standard' },
    { label: 'Centered Broadsheet', value: 'centered' },
];

const heroOptions = [
    { label: 'Split Lead + Supporting Rail', value: 'split' },
    { label: 'Wide Magazine Feature', value: 'magazine' },
    { label: 'Featured Story Slider', value: 'slider' },
    { label: '4-Card Bento Grid', value: 'bento' },
];

function applyPreset(preset: ColorPreset): void {
    themeForm.brand_color = preset.brand;
    themeForm.brand_dark_color = preset.dark;
    themeForm.brand_tint_color = preset.tint;
}

function saveTheme(): void {
    themeForm
        .transform(
            ({ logo_light: _l, logo_dark: _d, favicon: _f, ...payload }) =>
                payload,
        )
        .put(appearanceRoutes.update('theme').url, { preserveScroll: true });
}

function saveNavigation(): void {
    navForm.put(appearanceRoutes.update('navigation').url, {
        preserveScroll: true,
    });
}

function saveHomepage(): void {
    homeForm.put(appearanceRoutes.update('homepage').url, {
        preserveScroll: true,
    });
}

function addLink(list: CustomLinkItem[]): void {
    list.push({
        url: '/',
        new_tab: false,
        label: Object.fromEntries(locales.value.map((l) => [l, ''])),
    });
}

function removeLink(list: CustomLinkItem[], item: CustomLinkItem): void {
    const index = list.indexOf(item);

    if (index !== -1) {
        list.splice(index, 1);
    }
}

const previewSiteName = computed(
    () =>
        themeForm.site_name[previewLang.value] ||
        props.previewText[previewLang.value]?.site_name ||
        '',
);

const previewTagline = computed(
    () =>
        themeForm.tagline[previewLang.value] ||
        props.previewText[previewLang.value]?.tagline ||
        '',
);

function formError(
    errors: Record<string, string | undefined>,
    key: string,
): string | undefined {
    return errors[key];
}

useFormGuard(themeForm, navForm, homeForm);
</script>

<template>
    <Head title="Appearance Studio" />

    <div class="admin-page">
        <div class="admin-page__header">
            <Heading
                title="Appearance Studio"
                description="How the public website looks: logo and colours, the menu and footer, and the top story area of the homepage. The rows of stories below it are set in Homepage Layout."
            />
            <Link
                :href="homepageIndex()"
                class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-border bg-card px-3 text-xs font-semibold transition hover:bg-muted"
            >
                <LayoutTemplate class="size-3.5 text-muted-foreground" />
                <span>Manage Homepage Sections</span>
            </Link>
        </div>

        <div class="grid items-start gap-6 xl:grid-cols-[1.2fr_1fr]">
            <div class="min-w-0">
                <Tabs value="theme">
                    <TabList>
                        <Tab value="theme">
                            <i class="pi pi-palette mr-2" />Branding &amp; Theme
                        </Tab>
                        <Tab value="navigation">
                            <i class="pi pi-compass mr-2" />Header &amp; Footer
                        </Tab>
                        <Tab value="homepage">
                            <i class="pi pi-th-large mr-2" />Homepage top
                        </Tab>
                        <Tab value="loader">
                            <i class="pi pi-spinner mr-2" />Loading
                        </Tab>
                    </TabList>

                    <TabPanels class="!px-0">
                        <TabPanel value="theme">
                            <form
                                class="admin-panel space-y-5"
                                @submit.prevent="saveTheme"
                            >
                                <header class="admin-panel__head">
                                    <span class="admin-panel__badge">
                                        <Palette class="size-4" />
                                    </span>
                                    <div>
                                        <h2>Brand and colours</h2>
                                        <p>
                                            Used on the public website’s header,
                                            buttons, dividers and badges.
                                        </p>
                                    </div>
                                </header>

                                <div class="admin-panel__body space-y-5">
                                    <div>
                                        <p class="mb-2 text-xs font-semibold">
                                            Editorial palette presets
                                        </p>
                                        <div class="flex flex-wrap gap-2">
                                            <button
                                                v-for="preset in presets"
                                                :key="preset.key"
                                                type="button"
                                                :disabled="!editable"
                                                class="inline-flex items-center gap-2 rounded-lg border px-3 py-1.5 text-xs font-medium transition"
                                                :class="
                                                    themeForm.brand_color.toLowerCase() ===
                                                    preset.brand.toLowerCase()
                                                        ? 'border-foreground bg-muted font-semibold'
                                                        : 'border-border bg-card hover:bg-muted/60'
                                                "
                                                @click="applyPreset(preset)"
                                            >
                                                <span
                                                    class="size-3 rounded-full"
                                                    :style="{
                                                        backgroundColor:
                                                            preset.brand,
                                                    }"
                                                />
                                                <span>{{ preset.label }}</span>
                                            </button>
                                        </div>
                                    </div>

                                    <div
                                        class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4"
                                    >
                                        <FormField
                                            label="Primary brand"
                                            input-id="brand_color"
                                            :error="
                                                themeForm.errors.brand_color
                                            "
                                        >
                                            <div
                                                class="flex items-center gap-2"
                                            >
                                                <input
                                                    v-model="
                                                        themeForm.brand_color
                                                    "
                                                    type="color"
                                                    :disabled="!editable"
                                                    class="h-9 w-11 cursor-pointer rounded border border-border bg-transparent p-0.5"
                                                />
                                                <InputText
                                                    id="brand_color"
                                                    v-model="
                                                        themeForm.brand_color
                                                    "
                                                    :disabled="!editable"
                                                    class="w-full font-mono text-xs"
                                                />
                                            </div>
                                        </FormField>

                                        <FormField
                                            label="Hover / dark accent"
                                            input-id="brand_dark_color"
                                            :error="
                                                themeForm.errors
                                                    .brand_dark_color
                                            "
                                        >
                                            <div
                                                class="flex items-center gap-2"
                                            >
                                                <input
                                                    v-model="
                                                        themeForm.brand_dark_color
                                                    "
                                                    type="color"
                                                    :disabled="!editable"
                                                    class="h-9 w-11 cursor-pointer rounded border border-border bg-transparent p-0.5"
                                                />
                                                <InputText
                                                    id="brand_dark_color"
                                                    v-model="
                                                        themeForm.brand_dark_color
                                                    "
                                                    :disabled="!editable"
                                                    class="w-full font-mono text-xs"
                                                />
                                            </div>
                                        </FormField>

                                        <FormField
                                            label="Highlight tint"
                                            input-id="brand_tint_color"
                                            :error="
                                                themeForm.errors
                                                    .brand_tint_color
                                            "
                                        >
                                            <div
                                                class="flex items-center gap-2"
                                            >
                                                <input
                                                    v-model="
                                                        themeForm.brand_tint_color
                                                    "
                                                    type="color"
                                                    :disabled="!editable"
                                                    class="h-9 w-11 cursor-pointer rounded border border-border bg-transparent p-0.5"
                                                />
                                                <InputText
                                                    id="brand_tint_color"
                                                    v-model="
                                                        themeForm.brand_tint_color
                                                    "
                                                    :disabled="!editable"
                                                    class="w-full font-mono text-xs"
                                                />
                                            </div>
                                        </FormField>

                                        <FormField
                                            label="Footer surface"
                                            input-id="footer_bg_color"
                                            :error="
                                                themeForm.errors.footer_bg_color
                                            "
                                        >
                                            <div
                                                class="flex items-center gap-2"
                                            >
                                                <input
                                                    v-model="
                                                        themeForm.footer_bg_color
                                                    "
                                                    type="color"
                                                    :disabled="!editable"
                                                    class="h-9 w-11 cursor-pointer rounded border border-border bg-transparent p-0.5"
                                                />
                                                <InputText
                                                    id="footer_bg_color"
                                                    v-model="
                                                        themeForm.footer_bg_color
                                                    "
                                                    :disabled="!editable"
                                                    class="w-full font-mono text-xs"
                                                />
                                            </div>
                                        </FormField>
                                    </div>

                                    <div class="grid gap-4 md:grid-cols-3">
                                        <FormField
                                            label="Masthead logo (Light)"
                                            :error="
                                                themeForm.errors.logo_light_id
                                            "
                                            hint="PNG, JPG or WebP (stored as WebP)."
                                        >
                                            <MediaField
                                                v-model="
                                                    themeForm.logo_light_id
                                                "
                                                v-model:media="
                                                    themeForm.logo_light
                                                "
                                                label="Choose logo"
                                            />
                                        </FormField>
                                        <FormField
                                            label="Footer logo (Dark)"
                                            :error="
                                                themeForm.errors.logo_dark_id
                                            "
                                            hint="Light-colored mark for dark footer."
                                        >
                                            <MediaField
                                                v-model="themeForm.logo_dark_id"
                                                v-model:media="
                                                    themeForm.logo_dark
                                                "
                                                label="Choose footer logo"
                                            />
                                        </FormField>
                                        <FormField
                                            label="Browser favicon"
                                            :error="themeForm.errors.favicon_id"
                                            hint="Square icon (64×64+)."
                                        >
                                            <MediaField
                                                v-model="themeForm.favicon_id"
                                                v-model:media="
                                                    themeForm.favicon
                                                "
                                                label="Choose favicon"
                                            />
                                        </FormField>
                                    </div>

                                    <div
                                        v-for="loc in locales"
                                        :key="loc"
                                        class="grid gap-4 rounded-lg border border-border p-4 md:grid-cols-2"
                                    >
                                        <FormField
                                            :label="`Publication name (${localeNames[loc] ?? loc})`"
                                            :input-id="`sname-${loc}`"
                                            :error="
                                                formError(
                                                    themeForm.errors,
                                                    `site_name.${loc}`,
                                                )
                                            "
                                        >
                                            <InputText
                                                :id="`sname-${loc}`"
                                                v-model="
                                                    themeForm.site_name[loc]
                                                "
                                                :disabled="!editable"
                                                :placeholder="
                                                    previewText[loc]?.site_name
                                                "
                                                class="w-full"
                                            />
                                        </FormField>
                                        <FormField
                                            :label="`Masthead tagline (${localeNames[loc] ?? loc})`"
                                            :input-id="`tag-${loc}`"
                                            :error="
                                                formError(
                                                    themeForm.errors,
                                                    `tagline.${loc}`,
                                                )
                                            "
                                        >
                                            <InputText
                                                :id="`tag-${loc}`"
                                                v-model="themeForm.tagline[loc]"
                                                :disabled="!editable"
                                                :placeholder="
                                                    previewText[loc]?.tagline
                                                "
                                                class="w-full"
                                            />
                                        </FormField>
                                    </div>
                                </div>

                                <footer
                                    v-if="editable"
                                    class="admin-panel__footer"
                                >
                                    <Button
                                        type="submit"
                                        label="Save branding & theme"
                                        icon="pi pi-check"
                                        :loading="themeForm.processing"
                                    />
                                </footer>
                            </form>
                        </TabPanel>

                        <TabPanel value="navigation">
                            <form
                                class="admin-panel space-y-5"
                                @submit.prevent="saveNavigation"
                            >
                                <header class="admin-panel__head">
                                    <div>
                                        <h2>
                                            Header masthead, menus &amp; footer
                                        </h2>
                                        <p>
                                            Control header layout, edition
                                            strips, and custom header/footer
                                            links.
                                        </p>
                                    </div>
                                </header>

                                <div class="admin-panel__body space-y-5">
                                    <FormField
                                        label="Masthead alignment"
                                        :error="navForm.errors.masthead_layout"
                                    >
                                        <SelectButton
                                            v-model="navForm.masthead_layout"
                                            :options="mastheadOptions"
                                            option-label="label"
                                            option-value="value"
                                            :disabled="!editable"
                                            :allow-empty="false"
                                        />
                                    </FormField>

                                    <div class="grid gap-3 sm:grid-cols-2">
                                        <label
                                            class="flex items-center gap-2.5 rounded-lg border border-border p-3 text-xs font-medium"
                                        >
                                            <ToggleSwitch
                                                v-model="navForm.sticky_nav"
                                                :disabled="!editable"
                                            />
                                            <span>Sticky category bar</span>
                                        </label>
                                        <label
                                            class="flex items-center gap-2.5 rounded-lg border border-border p-3 text-xs font-medium"
                                        >
                                            <ToggleSwitch
                                                v-model="navForm.show_date_bar"
                                                :disabled="!editable"
                                            />
                                            <span
                                                >Show today's date above the
                                                logo</span
                                            >
                                        </label>
                                    </div>

                                    <div class="space-y-2.5">
                                        <div
                                            class="flex items-center justify-between"
                                        >
                                            <span class="text-xs font-semibold"
                                                >Links in the top strip (shown
                                                above the logo when you add
                                                any)</span
                                            >
                                            <Button
                                                v-if="editable"
                                                type="button"
                                                label="Add link"
                                                icon="pi pi-plus"
                                                size="small"
                                                text
                                                @click="
                                                    addLink(
                                                        navForm.header_links,
                                                    )
                                                "
                                            />
                                        </div>
                                        <div
                                            v-for="link in navForm.header_links"
                                            :key="
                                                link.url +
                                                JSON.stringify(link.label)
                                            "
                                            class="grid items-end gap-2 rounded-lg border border-border p-3 sm:grid-cols-[1fr_1fr_1.2fr_auto]"
                                        >
                                            <template
                                                v-for="loc in locales"
                                                :key="loc"
                                            >
                                                <FormField
                                                    :label="`Label (${loc.toUpperCase()})`"
                                                >
                                                    <InputText
                                                        v-model="
                                                            link.label[loc]
                                                        "
                                                        size="small"
                                                        class="w-full"
                                                    />
                                                </FormField>
                                            </template>
                                            <FormField label="Path or URL">
                                                <InputText
                                                    v-model="link.url"
                                                    size="small"
                                                    placeholder="/contact or full URL"
                                                    class="w-full"
                                                />
                                            </FormField>
                                            <button
                                                type="button"
                                                class="inline-flex size-8 items-center justify-center rounded text-destructive hover:bg-muted"
                                                aria-label="Remove link"
                                                @click="
                                                    removeLink(
                                                        navForm.header_links,
                                                        link,
                                                    )
                                                "
                                            >
                                                <Trash2 class="size-4" />
                                            </button>
                                        </div>
                                    </div>

                                    <div
                                        v-for="loc in locales"
                                        :key="'ft-' + loc"
                                        class="space-y-3 rounded-lg border border-border p-4"
                                    >
                                        <h3
                                            class="text-xs font-semibold uppercase"
                                        >
                                            Footer copy ({{
                                                localeNames[loc] ?? loc
                                            }})
                                        </h3>
                                        <FormField label="About the newsroom">
                                            <Textarea
                                                v-model="
                                                    navForm.footer_about[loc]
                                                "
                                                rows="2"
                                                :disabled="!editable"
                                                class="w-full"
                                            />
                                        </FormField>
                                        <FormField
                                            label="Copyright / masthead line"
                                        >
                                            <InputText
                                                v-model="
                                                    navForm.footer_copyright[
                                                        loc
                                                    ]
                                                "
                                                :disabled="!editable"
                                                class="w-full"
                                            />
                                        </FormField>
                                    </div>

                                    <div class="space-y-2.5">
                                        <div
                                            class="flex items-center justify-between"
                                        >
                                            <span class="text-xs font-semibold"
                                                >Custom footer policy &amp; info
                                                links</span
                                            >
                                            <Button
                                                v-if="editable"
                                                type="button"
                                                label="Add footer link"
                                                icon="pi pi-plus"
                                                size="small"
                                                text
                                                @click="
                                                    addLink(
                                                        navForm.footer_links,
                                                    )
                                                "
                                            />
                                        </div>
                                        <div
                                            v-for="link in navForm.footer_links"
                                            :key="
                                                link.url +
                                                JSON.stringify(link.label)
                                            "
                                            class="grid items-end gap-2 rounded-lg border border-border p-3 sm:grid-cols-[1fr_1fr_1.2fr_auto]"
                                        >
                                            <template
                                                v-for="loc in locales"
                                                :key="loc"
                                            >
                                                <FormField
                                                    :label="`Label (${loc.toUpperCase()})`"
                                                >
                                                    <InputText
                                                        v-model="
                                                            link.label[loc]
                                                        "
                                                        size="small"
                                                        class="w-full"
                                                    />
                                                </FormField>
                                            </template>
                                            <FormField label="Path or URL">
                                                <InputText
                                                    v-model="link.url"
                                                    size="small"
                                                    placeholder="/contact or full URL"
                                                    class="w-full"
                                                />
                                            </FormField>
                                            <button
                                                type="button"
                                                class="inline-flex size-8 items-center justify-center rounded text-destructive hover:bg-muted"
                                                aria-label="Remove footer link"
                                                @click="
                                                    removeLink(
                                                        navForm.footer_links,
                                                        link,
                                                    )
                                                "
                                            >
                                                <Trash2 class="size-4" />
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <footer
                                    v-if="editable"
                                    class="admin-panel__footer"
                                >
                                    <Button
                                        type="submit"
                                        label="Save header & footer"
                                        icon="pi pi-check"
                                        :loading="navForm.processing"
                                    />
                                </footer>
                            </form>
                        </TabPanel>

                        <TabPanel value="homepage">
                            <form
                                class="admin-panel space-y-5"
                                @submit.prevent="saveHomepage"
                            >
                                <header class="admin-panel__head">
                                    <div>
                                        <h2>Top story area</h2>
                                        <p>
                                            The first thing readers see on the
                                            homepage: the lead story layout and
                                            the Most read and Latest lists.
                                        </p>
                                    </div>
                                </header>

                                <div class="admin-panel__body space-y-5">
                                    <FormField
                                        label="Top story layout"
                                        input-id="hero_layout"
                                        :error="homeForm.errors.hero_layout"
                                    >
                                        <Select
                                            v-model="homeForm.hero_layout"
                                            input-id="hero_layout"
                                            :options="heroOptions"
                                            option-label="label"
                                            option-value="value"
                                            :disabled="!editable"
                                            class="w-full"
                                        />
                                    </FormField>

                                    <FormField
                                        label="Pinned lead story (optional)"
                                        input-id="pinned_lead_article_id"
                                        :error="
                                            homeForm.errors
                                                .pinned_lead_article_id
                                        "
                                        hint="Leave empty to automatically promote the newest featured story."
                                    >
                                        <Select
                                            v-model="
                                                homeForm.pinned_lead_article_id
                                            "
                                            input-id="pinned_lead_article_id"
                                            :options="featuredArticles"
                                            option-label="label"
                                            option-value="value"
                                            placeholder="Automatic (newest featured story)"
                                            show-clear
                                            filter
                                            :disabled="!editable"
                                            class="w-full"
                                        />
                                    </FormField>

                                    <div class="grid gap-3 sm:grid-cols-3">
                                        <label
                                            class="flex items-center gap-2.5 rounded-lg border border-border p-3 text-xs font-medium"
                                        >
                                            <ToggleSwitch
                                                v-model="homeForm.show_latest"
                                                :disabled="!editable"
                                            />
                                            <span>Show Latest News grid</span>
                                        </label>
                                        <label
                                            class="flex items-center gap-2.5 rounded-lg border border-border p-3 text-xs font-medium"
                                        >
                                            <ToggleSwitch
                                                v-model="homeForm.show_popular"
                                                :disabled="!editable"
                                            />
                                            <span>Show Most Read rail</span>
                                        </label>
                                        <label
                                            class="flex items-center gap-2.5 rounded-lg border border-border p-3 text-xs font-medium"
                                        >
                                            <ToggleSwitch
                                                v-model="
                                                    homeForm.show_trending_strip
                                                "
                                                :disabled="!editable"
                                            />
                                            <span>Show Trending strip</span>
                                        </label>
                                    </div>
                                </div>

                                <footer
                                    v-if="editable"
                                    class="admin-panel__footer"
                                >
                                    <Button
                                        type="submit"
                                        label="Save top story area"
                                        icon="pi pi-check"
                                        :loading="homeForm.processing"
                                    />
                                </footer>
                            </form>
                        </TabPanel>

                        <TabPanel value="loader">
                            <LoaderSettingsPanel
                                :values="values.loader"
                                :editable="editable"
                            />
                        </TabPanel>
                    </TabPanels>
                </Tabs>
            </div>

            <aside class="admin-panel xl:sticky xl:top-20">
                <header class="admin-panel__head admin-panel__head--split">
                    <div class="flex items-center gap-2">
                        <Eye class="size-4 text-muted-foreground" />
                        <h2>Live storefront preview</h2>
                    </div>
                    <div
                        class="inline-flex rounded-md border border-border bg-muted/60 p-0.5 text-[11px]"
                    >
                        <button
                            v-for="loc in locales"
                            :key="loc"
                            type="button"
                            class="rounded px-2 py-0.5 font-semibold"
                            :class="
                                previewLang === loc
                                    ? 'bg-card text-foreground shadow-2xs'
                                    : 'text-muted-foreground'
                            "
                            @click="previewLang = loc"
                        >
                            {{ loc.toUpperCase() }}
                        </button>
                    </div>
                </header>

                <div class="bg-white text-[#141414]">
                    <div
                        v-if="navForm.show_date_bar"
                        class="flex items-center justify-between border-b border-gray-200 bg-gray-50 px-4 py-1.5 text-[11px] text-gray-600"
                    >
                        <span>Dhaka Edition · Live Updates</span>
                        <span class="flex gap-2">
                            <span
                                v-for="(l, i) in navForm.header_links"
                                :key="i"
                                class="font-medium underline"
                                >{{ l.label[previewLang] || 'Link' }}</span
                            >
                        </span>
                    </div>

                    <div
                        class="flex items-center gap-3 border-b border-gray-200 px-4 py-3"
                        :class="
                            navForm.masthead_layout === 'centered'
                                ? 'flex-col text-center'
                                : 'justify-between'
                        "
                    >
                        <div class="flex items-center gap-2.5">
                            <img
                                v-if="themeForm.logo_light?.url"
                                :src="themeForm.logo_light.url"
                                alt=""
                                class="h-8 w-auto object-contain"
                            />
                            <span
                                v-else
                                class="inline-flex size-8 items-center justify-center text-sm font-bold text-white"
                                :style="{
                                    backgroundColor: themeForm.brand_color,
                                }"
                            >
                                N
                            </span>
                            <div>
                                <div class="text-base leading-none font-bold">
                                    {{ previewSiteName }}
                                </div>
                                <div class="mt-1 text-[11px] text-gray-500">
                                    {{ previewTagline }}
                                </div>
                            </div>
                        </div>
                        <span
                            class="rounded border border-gray-200 px-2 py-0.5 text-[10px] font-semibold text-gray-600"
                            >{{ languageSwitchPreview }}</span
                        >
                    </div>

                    <div
                        class="flex gap-3 overflow-x-auto border-b border-gray-200 px-4 py-2 text-xs font-semibold text-gray-700"
                    >
                        <span
                            class="border-b-2 pb-1"
                            :style="{
                                borderColor: themeForm.brand_color,
                                color: themeForm.brand_color,
                            }"
                            >{{
                                previewText[previewLang]?.home ?? 'Home'
                            }}</span
                        >
                        <span
                            v-for="cat in menuCategories.slice(0, 5)"
                            :key="cat.id"
                            class="whitespace-nowrap"
                        >
                            {{ cat.name }}
                        </span>
                    </div>

                    <div
                        class="flex items-center gap-2 px-4 py-1.5 text-xs font-semibold text-white"
                        :style="{ backgroundColor: themeForm.brand_color }"
                    >
                        <span
                            class="py-0.2 bg-white px-1.5 text-[10px] font-bold uppercase"
                            :style="{ color: themeForm.brand_color }"
                        >
                            {{
                                previewText[previewLang]?.breaking ?? 'Breaking'
                            }}
                        </span>
                        <span class="truncate"
                            >Live breaking news bar adapts to your brand
                            color</span
                        >
                    </div>

                    <div class="space-y-4 p-4">
                        <div
                            v-if="homeForm.hero_layout === 'bento'"
                            class="grid grid-cols-2 gap-2.5"
                        >
                            <div
                                v-for="n in 4"
                                :key="n"
                                class="rounded border border-gray-200 p-2.5"
                                :style="{
                                    backgroundColor:
                                        n === 1
                                            ? themeForm.brand_tint_color
                                            : '#ffffff',
                                }"
                            >
                                <div
                                    class="mb-1.5 h-12 rounded-xs bg-gray-200"
                                />
                                <div class="text-xs font-bold">
                                    Featured Bento Story #{{ n }}
                                </div>
                            </div>
                        </div>
                        <div
                            v-else
                            class="grid gap-3"
                            :class="
                                homeForm.hero_layout === 'split'
                                    ? 'grid-cols-[1.5fr_1fr]'
                                    : 'grid-cols-1'
                            "
                        >
                            <div>
                                <div
                                    class="mb-2 flex h-24 items-end rounded-xs bg-gray-200 p-2"
                                    :style="{
                                        borderTop: `3px solid ${themeForm.brand_color}`,
                                    }"
                                >
                                    <span
                                        v-if="homeForm.hero_layout === 'slider'"
                                        class="rounded bg-black/70 px-2 py-0.5 text-[10px] text-white"
                                        >1 / 5 Slide</span
                                    >
                                </div>
                                <div class="text-sm leading-snug font-bold">
                                    Lead Headline Showcase ({{
                                        homeForm.hero_layout
                                    }})
                                </div>
                            </div>
                            <div
                                v-if="homeForm.hero_layout === 'split'"
                                class="space-y-2 border-l border-gray-200 pl-3 text-[11px] font-semibold"
                            >
                                <div>Supporting story one</div>
                                <div class="border-t border-gray-100 pt-2">
                                    Supporting story two
                                </div>
                                <div class="border-t border-gray-100 pt-2">
                                    Supporting story three
                                </div>
                            </div>
                        </div>

                        <div
                            v-if="homeForm.show_latest || homeForm.show_popular"
                            class="grid grid-cols-3 gap-2 border-t border-gray-200 pt-3 text-[11px]"
                        >
                            <div
                                v-if="homeForm.show_latest"
                                class="col-span-2 rounded bg-gray-50 p-2 font-semibold"
                            >
                                Latest Stories Grid
                            </div>
                            <div
                                v-if="homeForm.show_popular"
                                class="rounded p-2 font-semibold"
                                :style="{
                                    backgroundColor: themeForm.brand_tint_color,
                                }"
                            >
                                Most Read
                            </div>
                        </div>
                    </div>

                    <div
                        class="px-4 py-4 text-xs text-white/80"
                        :style="{ backgroundColor: themeForm.footer_bg_color }"
                    >
                        <div class="font-bold text-white">
                            {{ previewSiteName }}
                        </div>
                        <p
                            v-if="navForm.footer_about[previewLang]"
                            class="mt-1 line-clamp-2 text-[11px]"
                        >
                            {{ navForm.footer_about[previewLang] }}
                        </p>
                        <div class="mt-2 text-[10px] text-white/60">
                            {{
                                navForm.footer_copyright[previewLang] ||
                                `© 2026 ${previewSiteName}`
                            }}
                        </div>
                    </div>
                </div>
            </aside>
        </div>
    </div>
</template>
