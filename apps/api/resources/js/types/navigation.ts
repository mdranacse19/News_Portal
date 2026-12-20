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
    /** Only highlight on an exact URL match (not for child pages). */
    exact?: boolean;
    /** Shown when the user holds any of these permissions. */
    permission?: string | string[];
    developerOnly?: boolean;
    badge?: number | string | null;
    badgeTone?: 'default' | 'live' | 'warning';
    /** Screen-reader suffix for the badge, e.g. "in review". */
    badgeLabel?: string;
};

export type NavGroup = {
    label: string;
    /** Pinned groups render without a label and can't be collapsed. */
    pinned?: boolean;
    items: NavItem[];
};
