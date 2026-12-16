import { Link } from '@inertiajs/react';
import {
    SidebarGroup,
    SidebarMenu,
    SidebarMenuBadge,
    SidebarMenuButton,
    SidebarMenuItem,
    useSidebar,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { toUrl } from '@/lib/utils';
import type { SidebarNavItem } from '@/types';

type Props = {
    items: SidebarNavItem[];
};

/**
 * Daftar menu tunggal tanpa submenu: desain memakai satu tujuan per item
 * sehingga status aktif selalu tepat satu.
 */
export function NavMain({ items }: Props) {
    const { currentUrl } = useCurrentUrl();
    const { isMobile, setOpenMobile } = useSidebar();

    return (
        <SidebarGroup className="py-1">
            <SidebarMenu className="gap-1">
                {items.map((item) => (
                    <SidebarMenuItem key={item.title}>
                        <SidebarMenuButton
                            asChild
                            isActive={isItemActive(item, currentUrl)}
                            className="sidebar-glass-item min-h-11 gap-3 px-3 text-sidebar-foreground/80 group-data-[collapsible=icon]:mx-auto group-data-[collapsible=icon]:justify-center group-data-[collapsible=icon]:!p-0 data-[active=true]:font-semibold"
                            tooltip={{ children: item.title }}
                        >
                            <Link
                                href={item.href}
                                prefetch
                                onClick={() => {
                                    if (isMobile) {
                                        setOpenMobile(false);
                                    }
                                }}
                            >
                                {item.icon && (
                                    <item.icon
                                        aria-hidden="true"
                                        className="size-[18px]"
                                    />
                                )}
                                <span className="group-data-[collapsible=icon]:hidden">
                                    {item.title}
                                </span>
                            </Link>
                        </SidebarMenuButton>

                        {item.badge !== undefined && item.badge !== 0 && (
                            <SidebarMenuBadge className="bg-primary/10 text-primary">
                                {item.badge}
                            </SidebarMenuBadge>
                        )}
                    </SidebarMenuItem>
                ))}
            </SidebarMenu>
        </SidebarGroup>
    );
}

function isItemActive(item: SidebarNavItem, currentUrl: string): boolean {
    const target = new URL(toUrl(item.href), 'http://localhost').pathname;

    if (currentUrl === target) {
        return true;
    }

    if (!item.matchPrefix) {
        return false;
    }

    // Halaman "Buat Tiket" adalah tujuan tersendiri, bukan turunan daftar.
    return (
        currentUrl.startsWith(`${target}/`) &&
        !currentUrl.startsWith(`${target}/create`)
    );
}
