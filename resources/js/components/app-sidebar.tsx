import { Link, usePage } from '@inertiajs/react';
import { BarChart3, Bell, Database, LayoutGrid, Ticket, Users } from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import { index as adminMasterDataIndex } from '@/routes/admin/master-data';
import { index as adminNotificationsIndex } from '@/routes/admin/notifications';
import { index as adminReportsIndex } from '@/routes/admin/reports';
import { index as adminTicketsIndex } from '@/routes/admin/tickets';
import { index as adminUsersIndex } from '@/routes/admin/users';
import { index as ticketsIndex } from '@/routes/tickets';
import type { Auth, NavItem } from '@/types';

export function AppSidebar() {
    const { auth } = usePage<{ auth: Auth }>().props;

    const mainNavItems: NavItem[] =
        auth.user.role === 'admin'
            ? [
                  {
                      title: 'Dashboard',
                      href: dashboard(),
                      icon: LayoutGrid,
                  },
                  {
                      title: 'Semua Tiket',
                      href: adminTicketsIndex(),
                      icon: Ticket,
                  },
                  {
                      title: 'Master Data',
                      href: adminMasterDataIndex(),
                      icon: Database,
                  },
                  {
                      title: 'Log Notifikasi',
                      href: adminNotificationsIndex(),
                      icon: Bell,
                  },
                  {
                      title: 'Laporan',
                      href: adminReportsIndex(),
                      icon: BarChart3,
                  },
                  {
                      title: 'Kelola User',
                      href: adminUsersIndex(),
                      icon: Users,
                  },
              ]
            : [
                  {
                      title: 'Dashboard',
                      href: dashboard(),
                      icon: LayoutGrid,
                  },
                  {
                      title: 'Tiket Saya',
                      href: ticketsIndex(),
                      icon: Ticket,
                  },
              ];

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={mainNavItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
