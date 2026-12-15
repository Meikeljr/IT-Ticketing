import { Link, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { ChevronDown } from 'lucide-react';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenuAction,
    SidebarMenu,
    SidebarMenuBadge,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarMenuSub,
    SidebarMenuSubButton,
    SidebarMenuSubItem,
    useSidebar,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { cn, toUrl } from '@/lib/utils';
import type { SidebarNavSection } from '@/types';

type Props = {
    sections: SidebarNavSection[];
    search?: string;
};

export function NavMain({ sections, search = '' }: Props) {
    const normalizedSearch = search.trim().toLocaleLowerCase();
    const visibleSections = sections
        .map((section) => ({
            ...section,
            items: section.items
                .map((item) => {
                    if (!normalizedSearch) {
                        return item;
                    }

                    const matchingSubItems = item.subItems?.filter((subItem) =>
                        subItem.title
                            .toLocaleLowerCase()
                            .includes(normalizedSearch),
                    );
                    const itemMatches = item.title
                        .toLocaleLowerCase()
                        .includes(normalizedSearch);

                    if (!itemMatches && !matchingSubItems?.length) {
                        return null;
                    }

                    return itemMatches
                        ? item
                        : { ...item, subItems: matchingSubItems };
                })
                .filter((item) => item !== null),
        }))
        .filter((section) => section.items.length > 0);

    return (
        <>
            {visibleSections.length > 0 ? (
                visibleSections.map((section) => (
                    <SidebarGroup key={section.title} className="py-1">
                        <SidebarGroupLabel>{section.title}</SidebarGroupLabel>
                        <SidebarMenu>
                            {section.items.map((item) => (
                                <NavigationItem key={item.title} item={item} />
                            ))}
                        </SidebarMenu>
                    </SidebarGroup>
                ))
            ) : (
                <p
                    role="status"
                    className="px-4 py-3 text-sm text-muted-foreground"
                >
                    Tidak ada menu yang cocok.
                </p>
            )}
        </>
    );
}

function NavigationItem({
    item,
}: {
    item: SidebarNavSection['items'][number];
}) {
    const { isCurrentUrl } = useCurrentUrl();
    const page = usePage();
    const { isMobile, setOpenMobile } = useSidebar();
    const isActive = isCurrentUrl(item.href);
    const isSubItemActive =
        item.subItems?.some((subItem) =>
            isExactCurrentHref(subItem.href, page.url),
        ) ?? false;
    const [isOpen, setIsOpen] = useState(isActive || isSubItemActive);

    useEffect(() => {
        if (isActive || isSubItemActive) {
            setIsOpen(true);
        }
    }, [isActive, isSubItemActive]);

    const closeMobileDrawer = () => {
        if (isMobile) {
            setOpenMobile(false);
        }
    };

    return (
        <Collapsible
            asChild
            open={isOpen}
            onOpenChange={setIsOpen}
            className="group/collapsible"
        >
            <SidebarMenuItem>
                <SidebarMenuButton
                    asChild
                    isActive={isActive}
                    className={cn(
                        'sidebar-glass-item min-h-11 rounded-full px-3 text-sidebar-foreground/80 data-[active=true]:text-primary-foreground',
                        (item.badge !== undefined || item.subItems?.length) &&
                            'pr-8',
                    )}
                    tooltip={{ children: item.title }}
                >
                    <Link href={item.href} prefetch onClick={closeMobileDrawer}>
                        {item.icon && <item.icon aria-hidden="true" />}
                        <span>{item.title}</span>
                    </Link>
                </SidebarMenuButton>

                {item.badge !== undefined && (
                    <SidebarMenuBadge>{item.badge}</SidebarMenuBadge>
                )}

                {item.subItems && item.subItems.length > 0 && (
                    <>
                        <CollapsibleTrigger asChild>
                            <SidebarMenuAction
                                aria-label={`${isOpen ? 'Tutup' : 'Buka'} submenu ${item.title}`}
                                title={`${isOpen ? 'Tutup' : 'Buka'} submenu ${item.title}`}
                            >
                                <ChevronDown
                                    aria-hidden="true"
                                    className="transition-transform duration-200 group-data-[state=open]/collapsible:rotate-180"
                                />
                            </SidebarMenuAction>
                        </CollapsibleTrigger>

                        <CollapsibleContent className="sidebar-submenu-content">
                            <SidebarMenuSub>
                                {item.subItems.map((subItem) => (
                                    <SidebarMenuSubItem key={subItem.title}>
                                        <SidebarMenuSubButton
                                            asChild
                                            isActive={isExactCurrentHref(
                                                subItem.href,
                                                page.url,
                                            )}
                                            className="min-h-10 rounded-full px-3 text-sidebar-foreground/75 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground data-[active=true]:bg-sidebar-accent data-[active=true]:font-semibold data-[active=true]:text-sidebar-accent-foreground"
                                        >
                                            <Link
                                                href={subItem.href}
                                                prefetch
                                                onClick={closeMobileDrawer}
                                            >
                                                {subItem.title}
                                            </Link>
                                        </SidebarMenuSubButton>
                                    </SidebarMenuSubItem>
                                ))}
                            </SidebarMenuSub>
                        </CollapsibleContent>
                    </>
                )}
            </SidebarMenuItem>
        </Collapsible>
    );
}

function isExactCurrentHref(
    href: SidebarNavSection['items'][number]['href'],
    currentUrl: string,
): boolean {
    const origin =
        typeof window === 'undefined'
            ? 'http://localhost'
            : window.location.origin;
    const target = new URL(toUrl(href), origin);
    const current = new URL(currentUrl, origin);

    return (
        target.pathname === current.pathname && target.search === current.search
    );
}
