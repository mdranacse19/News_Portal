<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    ExternalLink,
    FolderTree,
    GalleryHorizontalEnd,
    Images,
    Inbox,
    LayoutGrid,
    LayoutTemplate,
    Megaphone,
    Newspaper,
    Palette,
    PanelTop,
    PenLine,
    Settings,
    ShieldCheck,
    Siren,
    Sparkles,
    Tags,
    Terminal,
    Users,
} from '@lucide/vue';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import NavFooter from '@/components/NavFooter.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { hasPermission, isDeveloper } from '@/lib/authorization';
import { dashboard } from '@/routes';
import { index as advertisementsIndex } from '@/routes/advertisements';
import { index as aiAssistantIndex } from '@/routes/ai-assistant';
import { index as appearanceIndex } from '@/routes/appearance';
import { index as articlesIndex } from '@/routes/articles';
import { index as authorsIndex } from '@/routes/authors';
import { index as bannersIndex } from '@/routes/banners';
import { index as breakingNewsIndex } from '@/routes/breaking-news';
import { index as categoriesIndex } from '@/routes/categories';
import { index as contactMessagesIndex } from '@/routes/contact-messages';
import { index as developerConsole } from '@/routes/developer';
import { index as galleriesIndex } from '@/routes/galleries';
import { index as homepageIndex } from '@/routes/homepage';
import { index as mediaIndex } from '@/routes/media';
import { index as rolesIndex } from '@/routes/roles';
import { index as siteSettingsIndex } from '@/routes/site-settings';
import { index as tagsIndex } from '@/routes/tags';
import { index as usersIndex } from '@/routes/users';
import type { NavGroup, NavItem } from '@/types';

const page = usePage();
const counts = computed(
    () => page.props.navCounts ?? { review: 0, breaking: 0, unreadMessages: 0 },
);

const groups = computed<NavGroup[]>(() => [
    {
        label: 'Newsroom',
        items: [
            { title: 'Dashboard', href: dashboard(), icon: LayoutGrid },
            {
                title: 'Breaking Desk',
                href: breakingNewsIndex(),
                icon: Siren,
                permission: 'breaking_news_access',
                badge: counts.value.breaking || null,
                badgeTone: 'live',
            },
            {
                title: 'Articles',
                href: articlesIndex(),
                icon: Newspaper,
                permission: 'article_access',
                badge: counts.value.review || null,
                badgeTone: 'warning',
            },
            {
                title: 'Categories',
                href: categoriesIndex(),
                icon: FolderTree,
                permission: 'category_access',
            },
            {
                title: 'Tags',
                href: tagsIndex(),
                icon: Tags,
                permission: 'tag_access',
            },
            {
                title: 'Authors',
                href: authorsIndex(),
                icon: PenLine,
                permission: 'author_access',
            },
        ],
    },
    {
        label: 'Storefront',
        items: [
            {
                title: 'Homepage Layout',
                href: homepageIndex(),
                icon: LayoutTemplate,
                permission: 'homepage_section_access',
            },
            {
                title: 'Appearance Studio',
                href: appearanceIndex(),
                icon: Palette,
                permission: 'appearance_access',
            },
        ],
    },
    {
        label: 'Media',
        items: [
            {
                title: 'Media Library',
                href: mediaIndex(),
                icon: Images,
                permission: 'media_access',
            },
            {
                title: 'Galleries',
                href: galleriesIndex(),
                icon: GalleryHorizontalEnd,
                permission: ['gallery_photo_access', 'gallery_video_access'],
            },
        ],
    },
    {
        label: 'Monetization',
        items: [
            {
                title: 'Advertisements',
                href: advertisementsIndex(),
                icon: Megaphone,
                permission: 'advertisement_access',
            },
            {
                title: 'Banners',
                href: bannersIndex(),
                icon: PanelTop,
                permission: 'banner_access',
            },
        ],
    },
    {
        label: 'Engagement',
        items: [
            {
                title: 'Contact Messages',
                href: contactMessagesIndex(),
                icon: Inbox,
                permission: 'contact_message_access',
                badge: counts.value.unreadMessages || null,
                badgeTone: 'warning',
            },
        ],
    },
    {
        label: 'Administration',
        items: [
            {
                title: 'Site Settings',
                href: siteSettingsIndex(),
                icon: Settings,
                permission: [
                    'setting_access',
                    'analytics_access',
                    'adsense_access',
                    'seo_access',
                ],
            },
            {
                title: 'AI Assistant',
                href: aiAssistantIndex(),
                icon: Sparkles,
                permission: 'ai_assistant_manage',
            },
            {
                title: 'Users',
                href: usersIndex(),
                icon: Users,
                permission: 'user_access',
            },
            {
                title: 'Roles & Permissions',
                href: rolesIndex(),
                icon: ShieldCheck,
                permission: 'role_access',
            },
        ],
    },
    {
        label: 'Developer',
        items: [
            {
                title: 'Developer Console',
                href: developerConsole(),
                icon: Terminal,
                developerOnly: true,
            },
        ],
    },
]);

function visible(item: NavItem): boolean {
    if (item.developerOnly) {
        return isDeveloper() && !page.props.auth.impersonation;
    }

    return !item.permission || hasPermission(item.permission);
}

const visibleGroups = computed(() =>
    groups.value
        .map((group) => ({ ...group, items: group.items.filter(visible) }))
        .filter((group) => group.items.length > 0),
);

const footerNavItems = computed<NavItem[]>(() => [
    {
        title: 'View public site',
        href: page.props.content.frontendUrl,
        icon: ExternalLink,
    },
]);
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent class="gap-3">
            <NavMain
                v-for="group in visibleGroups"
                :key="group.label"
                :label="group.label"
                :items="group.items"
            />
        </SidebarContent>

        <SidebarFooter>
            <NavFooter :items="footerNavItems" />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
