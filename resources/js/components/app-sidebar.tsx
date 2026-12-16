import { Link, usePage } from '@inertiajs/react';
import {
    Bell,
    ChartColumn,
    Database,
    House,
    Inbox,
    LogOut,
    Plus,
    Ticket,
    Users,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useInitials } from '@/hooks/use-initials';
import { dashboard, logout } from '@/routes';
import { edit as editProfile } from '@/routes/profile';
import { index as adminMasterDataIndex } from '@/routes/admin/master-data';
import { index as adminNotificationsIndex } from '@/routes/admin/notifications';
import { index as adminReportsIndex } from '@/routes/admin/reports';
import {
    create as adminTicketsCreate,
    index as adminTicketsIndex,
} from '@/routes/admin/tickets';
import { index as adminUsersIndex } from '@/routes/admin/users';
import {
    create as ticketCreate,
    index as ticketsIndex,
} from '@/routes/tickets';
import type { Auth, SidebarNavItem } from '@/types';

export function AppSidebar() {
    const { auth } = usePage<{ auth: Auth }>().props;
    const getInitials = useInitials();
    const isAdmin = auth.user.role === 'admin';

    const items: SidebarNavItem[] = isAdmin
        ? [
              {
                  title: 'Antrean Tiket',
                  href: adminTicketsIndex(),
                  icon: Inbox,
                  matchPrefix: true,
              },
              {
                  title: 'Buat Tiket',
                  href: adminTicketsCreate(),
                  icon: Plus,
                  matchPrefix: true,
              },
              {
                  title: 'Laporan',
                  href: adminReportsIndex(),
                  icon: ChartColumn,
                  matchPrefix: true,
              },
              {
                  title: 'Notifikasi',
                  href: adminNotificationsIndex(),
                  icon: Bell,
                  matchPrefix: true,
              },
              {
                  title: 'Kelola User',
                  href: adminUsersIndex(),
                  icon: Users,
                  matchPrefix: true,
              },
              {
                  title: 'Master Data',
                  href: adminMasterDataIndex(),
                  icon: Database,
                  matchPrefix: true,
              },
          ]
        : [
              {
                  title: 'Beranda',
                  href: dashboard(),
                  icon: House,
              },
              {
                  title: 'Buat Tiket',
                  href: ticketCreate(),
                  icon: Plus,
                  matchPrefix: true,
              },
              {
                  title: 'Tiket Saya',
                  href: ticketsIndex(),
                  icon: Ticket,
                  badge: auth.activeTicketCount ?? undefined,
                  matchPrefix: true,
              },
          ];

    const roleLabel = isAdmin
        ? 'IT Administrator'
        : (auth.department ?? 'Umum');

    return (
        <Sidebar
            collapsible="icon"
            variant="floating"
            className="p-3 group-data-[collapsible=icon]:p-2 md:p-5"
        >
            <SidebarHeader className="px-3 pt-4 pb-2">
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton
                            size="lg"
                            asChild
                            tooltip={{ children: 'IT Support Hub' }}
                            className="min-w-0 gap-3 rounded-2xl px-2 py-1.5 hover:bg-sidebar-accent/60"
                        >
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent className="px-2">
                <NavMain items={items} />
            </SidebarContent>

            <SidebarFooter className="px-3 pt-2 pb-3">
                <SidebarMenu className="gap-1.5">
                    <SidebarMenuItem>
                        <SidebarMenuButton
                            size="lg"
                            asChild
                            tooltip={{ children: auth.user.name }}
                            className="min-w-0 rounded-2xl px-2 py-1.5 hover:bg-sidebar-accent/60"
                        >
                            <Link href={editProfile()} prefetch>
                                <Avatar className="size-8 shrink-0">
                                    <AvatarFallback className="bg-primary/12 text-xs font-semibold text-primary">
                                        {getInitials(auth.user.name)}
                                    </AvatarFallback>
                                </Avatar>
                                <div className="grid min-w-0 flex-1 text-left leading-tight group-data-[collapsible=icon]:hidden">
                                    <span className="truncate text-sm font-semibold text-ink">
                                        {auth.user.name}
                                    </span>
                                    <span className="truncate text-[11px] text-meta">
                                        {roleLabel}
                                    </span>
                                </div>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>

                    <SidebarMenuItem>
                        <SidebarMenuButton
                            asChild
                            tooltip={{ children: 'Keluar' }}
                            className="min-h-10 rounded-2xl px-3 text-body hover:bg-sidebar-accent/60 hover:text-ink"
                        >
                            <Link
                                href={logout()}
                                as="button"
                                data-test="logout-button"
                            >
                                <LogOut aria-hidden="true" className="size-4" />
                                <span className="group-data-[collapsible=icon]:hidden">
                                    Keluar
                                </span>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarFooter>
        </Sidebar>
    );
}
