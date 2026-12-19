<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    ExternalLink,
    FolderTree,
    Images,
    LayoutGrid,
    Newspaper,
    PenLine,
    ShieldCheck,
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
import { index as articlesIndex } from '@/routes/articles';
import { index as authorsIndex } from '@/routes/authors';
import { index as categoriesIndex } from '@/routes/categories';
import { index as developerConsole } from '@/routes/developer';
import { index as mediaIndex } from '@/routes/media';
import { index as rolesIndex } from '@/routes/roles';
import { index as tagsIndex } from '@/routes/tags';
import { index as usersIndex } from '@/routes/users';
import type { NavGroup, NavItem } from '@/types';

const page = usePage();

const groups: NavGroup[] = [
    {
        label: 'Newsroom',
        items: [
            { title: 'Dashboard', href: dashboard(), icon: LayoutGrid },
            {
                title: 'Articles',
                href: articlesIndex(),
                icon: Newspaper,
                permission: 'article_access',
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
        label: 'Media',
        items: [
            {
                title: 'Media Library',
                href: mediaIndex(),
                icon: Images,
                permission: 'media_access',
            },
        ],
    },
    {
        label: 'Administration',
        items: [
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
];

function visible(item: NavItem): boolean {
    if (item.developerOnly) {
        return isDeveloper() && !page.props.auth.impersonation;
    }

    return !item.permission || hasPermission(item.permission);
}

const visibleGroups = computed(() =>
    groups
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

        <SidebarContent>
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
