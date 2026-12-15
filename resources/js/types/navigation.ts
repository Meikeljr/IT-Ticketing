import type { InertiaLinkProps } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';

export type BreadcrumbItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
};

export type NavItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
    icon?: LucideIcon | null;
    isActive?: boolean;
};

export type SidebarNavItem = NavItem & {
    badge?: string | number;
    subItems?: Pick<NavItem, 'title' | 'href'>[];
};

export type SidebarNavSection = {
    title: string;
    items: SidebarNavItem[];
};
