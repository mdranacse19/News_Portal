import type { InertiaLinkProps } from '@inertiajs/vue3';
import type { LucideIcon } from '@lucide/vue';

export type BreadcrumbItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
};

export type NavItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
    icon?: LucideIcon;
    isActive?: boolean;
    /** Shown when the user holds any of these permissions. */
    permission?: string | string[];
    developerOnly?: boolean;
    badge?: number | string | null;
    badgeTone?: 'default' | 'live' | 'warning';
};

export type NavGroup = {
    label: string;
    items: NavItem[];
};
