import { usePage } from '@inertiajs/vue3';
import {
    FileText,
    FolderTree,
    GalleryHorizontalEnd,
    History,
    Images,
    Inbox,
    Languages,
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
import type { ComputedRef } from 'vue';
import { computed, ref } from 'vue';
import { hasPermission, isDeveloper } from '@/lib/authorization';
import { dashboard } from '@/routes';
import { index as activityIndex } from '@/routes/activity';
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
import { index as languagesIndex } from '@/routes/languages';
import { index as mediaIndex } from '@/routes/media';
import { index as pagesIndex } from '@/routes/pages';
import { index as rolesIndex } from '@/routes/roles';
import { index as siteSettingsIndex } from '@/routes/site-settings';
import { index as tagsIndex } from '@/routes/tags';
import { index as usersIndex } from '@/routes/users';
import type { NavGroup, NavItem } from '@/types';

const commandPaletteOpen = ref(false);

/** Shared open state for the Ctrl+K quick navigation dialog. */
export function useCommandPalette() {
    return {
        open: commandPaletteOpen,
        show: (): void => {
            commandPaletteOpen.value = true;
        },
        toggle: (): void => {
            commandPaletteOpen.value = !commandPaletteOpen.value;
        },
    };
}

/**
 * Single source of truth for admin navigation. The sidebar renders it and
 * the command palette searches it, both filtered by the user's permissions.
 */
export function useAdminNavigation(): {
    groups: ComputedRef<NavGroup[]>;
    items: ComputedRef<(NavItem & { group: string })[]>;
} {
    const page = usePage();
    const counts = computed(
        () =>
            page.props.navCounts ?? {
                review: 0,
                breaking: 0,
                unreadMessages: 0,
                notifications: 0,
            },
    );

    const all = computed<NavGroup[]>(() => [
        {
            label: 'Desk',
            pinned: true,
            items: [
                {
                    title: 'Dashboard',
                    href: dashboard(),
                    icon: LayoutGrid,
                    exact: true,
                },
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
                    badgeLabel: 'waiting for an editor',
                },
            ],
        },
        {
            label: 'Content',
            items: [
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
                    permission: [
                        'gallery_photo_access',
                        'gallery_video_access',
                    ],
                },
            ],
        },
        {
            label: 'Storefront & Revenue',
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
                {
                    title: 'Site Pages',
                    href: pagesIndex(),
                    icon: FileText,
                    permission: 'page_access',
                },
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
                {
                    title: 'Contact Messages',
                    href: contactMessagesIndex(),
                    icon: Inbox,
                    permission: 'contact_message_access',
                    badge: counts.value.unreadMessages || null,
                    badgeTone: 'warning',
                    badgeLabel: 'unread',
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
                    title: 'Languages',
                    href: languagesIndex(),
                    icon: Languages,
                    permission: 'language_access',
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
                {
                    title: 'Activity Log',
                    href: activityIndex(),
                    icon: History,
                    permission: 'activity_log_access',
                },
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

    const groups = computed(() =>
        all.value
            .map((group) => ({ ...group, items: group.items.filter(visible) }))
            .filter((group) => group.items.length > 0),
    );

    const items = computed(() =>
        groups.value.flatMap((group) =>
            group.items.map((item) => ({ ...item, group: group.label })),
        ),
    );

    return { groups, items };
}
