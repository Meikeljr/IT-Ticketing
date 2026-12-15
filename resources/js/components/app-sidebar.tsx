import { Link, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import type { LucideIcon } from 'lucide-react';
import {
    BarChart3,
    Bell,
    Database,
    LayoutGrid,
    Search,
    Settings2,
    Ticket,
    Users,
    X,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import { Input } from '@/components/ui/input';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarGroupLabel,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarTrigger,
    useSidebar,
} from '@/components/ui/sidebar';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { cn } from '@/lib/utils';
import { dashboard } from '@/routes';
import { index as adminMasterDataIndex } from '@/routes/admin/master-data';
import { index as adminNotificationsIndex } from '@/routes/admin/notifications';
import { index as adminReportsIndex } from '@/routes/admin/reports';
import { index as adminTicketsIndex } from '@/routes/admin/tickets';
import { index as adminUsersIndex } from '@/routes/admin/users';
import { edit as editAppearance } from '@/routes/appearance';
import { index as ticketsIndex } from '@/routes/tickets';
import type { Auth, SidebarNavItem, SidebarNavSection } from '@/types';

export function AppSidebar() {
    const { auth } = usePage<{ auth: Auth }>().props;
    const { setOpen, setOpenMobile, state, isMobile } = useSidebar();
    const [search, setSearch] = useState('');
    const [focusSearchWhenExpanded, setFocusSearchWhenExpanded] =
        useState(false);
    const searchInputRef = useRef<HTMLInputElement>(null);

    const navigationSections: SidebarNavSection[] = [
        {
            title: 'Ruang kerja',
            items: [
                {
                    title: 'Dashboard',
                    href: dashboard(),
                    icon: LayoutGrid,
                },
                auth.user.role === 'admin'
                    ? {
                          title: 'Semua Tiket',
                          href: adminTicketsIndex(),
                          icon: Ticket,
                          subItems: [
                              {
                                  title: 'Tiket terbuka',
                                  href: adminTicketsIndex({
                                      query: { status: 'open' },
                                  }),
                              },
                              {
                                  title: 'Dalam proses',
                                  href: adminTicketsIndex({
                                      query: { status: 'in_progress' },
                                  }),
                              },
                              {
                                  title: 'Menunggu',
                                  href: adminTicketsIndex({
                                      query: { status: 'pending' },
                                  }),
                              },
                          ],
                      }
                    : {
                          title: 'Tiket Saya',
                          href: ticketsIndex(),
                          icon: Ticket,
                      },
            ],
        },
        ...(auth.user.role === 'admin'
            ? [
                  {
                      title: 'Pengelolaan',
                      items: [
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
                      ],
                  },
              ]
            : []),
    ];

    useEffect(() => {
        if (focusSearchWhenExpanded && (isMobile || state === 'expanded')) {
            searchInputRef.current?.focus();
            setFocusSearchWhenExpanded(false);
        }
    }, [focusSearchWhenExpanded, isMobile, state]);

    const isExpanded = isMobile || state === 'expanded';
    const utilityItems: UtilityItem[] = [
        {
            title: 'Dashboard',
            href: dashboard(),
            icon: LayoutGrid,
        },
        {
            title: auth.user.role === 'admin' ? 'Semua Tiket' : 'Tiket Saya',
            href:
                auth.user.role === 'admin'
                    ? adminTicketsIndex()
                    : ticketsIndex(),
            icon: Ticket,
        },
        ...(auth.user.role === 'admin'
            ? [
                  {
                      title: 'Log Notifikasi',
                      href: adminNotificationsIndex(),
                      icon: Bell,
                  },
              ]
            : []),
    ];

    return (
        <>
            <Sidebar collapsible="icon" variant="floating" className="sidebar-floating-frame">
                <SidebarHeader className="gap-3 px-3 pb-2 pt-4">
                    <SidebarMenu>
                        <SidebarMenuItem className="flex items-center gap-1">
                            <SidebarMenuButton
                                size="lg"
                                asChild
                                className="min-w-0 flex-1 rounded-2xl px-2 py-1 hover:bg-sidebar-accent/70"
                            >
                                <Link
                                    href={dashboard()}
                                    prefetch
                                    onClick={() => {
                                        if (isMobile) {
                                            setOpenMobile(false);
                                        }
                                    }}
                                >
                                    <AppLogo />
                                </Link>
                            </SidebarMenuButton>
                            <SidebarTrigger
                                aria-label="Tutup menu"
                                className="size-11 shrink-0 md:hidden"
                            />
                            <SidebarTrigger
                                aria-label="Ciutkan sidebar"
                                className="hidden size-11 shrink-0 group-data-[collapsible=icon]:hidden md:inline-flex"
                            />
                        </SidebarMenuItem>
                    </SidebarMenu>
                </SidebarHeader>

                <SidebarContent className="gap-1 px-2">
                    <SidebarGroup className="py-1">
                        {isExpanded ? (
                            <>
                                <SidebarGroupLabel asChild>
                                    <label htmlFor="sidebar-navigation-search">
                                        Cari menu
                                    </label>
                                </SidebarGroupLabel>
                                <div className="relative">
                                    <Search
                                        aria-hidden="true"
                                        className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                                    />
                                    <Input
                                        ref={searchInputRef}
                                        id="sidebar-navigation-search"
                                        type="search"
                                        value={search}
                                        onChange={(event) =>
                                            setSearch(event.target.value)
                                        }
                                        placeholder="Search..."
                                        className="sidebar-glass-search h-11 pr-12 pl-9 shadow-none placeholder:text-sidebar-foreground/50 focus-visible:ring-2 focus-visible:ring-sidebar-ring"
                                    />
                                    {search.length > 0 && (
                                        <button
                                            type="button"
                                            aria-label="Hapus pencarian menu"
                                            onClick={() => {
                                                setSearch('');
                                                searchInputRef.current?.focus();
                                            }}
                                            className="absolute top-1/2 right-1 inline-flex size-9 -translate-y-1/2 items-center justify-center rounded-full text-sidebar-foreground/60 transition-colors hover:bg-sidebar-accent hover:text-sidebar-accent-foreground focus-visible:ring-2 focus-visible:ring-sidebar-ring"
                                        >
                                            <X
                                                aria-hidden="true"
                                                className="size-4"
                                            />
                                        </button>
                                    )}
                                </div>
                            </>
                        ) : (
                            <SidebarMenu>
                                <SidebarMenuItem>
                                    <SidebarMenuButton
                                        type="button"
                                        aria-label="Buka pencarian menu"
                                        tooltip="Cari menu"
                                        onClick={() => {
                                            setFocusSearchWhenExpanded(true);
                                            setOpen(true);
                                        }}
                                    >
                                        <Search aria-hidden="true" />
                                    </SidebarMenuButton>
                                </SidebarMenuItem>
                            </SidebarMenu>
                        )}
                    </SidebarGroup>

                    <NavMain sections={navigationSections} search={search} />
                </SidebarContent>

                <SidebarFooter className="px-3 pb-3 pt-2">
                    <NavUser />
                </SidebarFooter>
            </Sidebar>

            <SidebarUtilityRail
                items={utilityItems}
                appearanceHref={editAppearance()}
            />
        </>
    );
}

type UtilityItem = Pick<SidebarNavItem, 'title' | 'href'> & {
    icon: LucideIcon;
};

function SidebarUtilityRail({
    items,
    appearanceHref,
}: {
    items: UtilityItem[];
    appearanceHref: SidebarNavItem['href'];
}) {
    const { isCurrentUrl } = useCurrentUrl();
    const { state } = useSidebar();

    return (
        <aside
            aria-label="Akses cepat"
            className="hidden h-svh w-[4.25rem] shrink-0 items-center justify-center py-4 pr-3 md:flex"
        >
            <nav className="sidebar-utility-rail flex max-h-[calc(100svh-2rem)] w-12 flex-col items-center justify-between gap-2 overflow-y-auto rounded-full border p-1.5">
                <div className="flex flex-col items-center gap-2">
                    {state === 'collapsed' && (
                        <>
                            <Tooltip>
                                <TooltipTrigger asChild>
                                    <SidebarTrigger
                                        aria-label="Luaskan sidebar"
                                        className="size-11 rounded-xl"
                                    />
                                </TooltipTrigger>
                                <TooltipContent side="right">
                                    Luaskan sidebar
                                </TooltipContent>
                            </Tooltip>

                            <div
                                aria-hidden="true"
                                className="my-1 h-px w-6 bg-sidebar-border"
                            />
                        </>
                    )}

                    {items.map((item) => (
                        <Tooltip key={item.title}>
                            <TooltipTrigger asChild>
                                <Link
                                    href={item.href}
                                    prefetch
                                    aria-label={item.title}
                                    aria-current={
                                        isCurrentUrl(item.href)
                                            ? 'page'
                                            : undefined
                                    }
                                    className={cn(
                                        'sidebar-utility-button inline-flex size-10 shrink-0 items-center justify-center focus-visible:ring-2 focus-visible:ring-sidebar-ring focus-visible:outline-none active:scale-95',
                                        isCurrentUrl(item.href) &&
                                            'bg-primary text-primary-foreground',
                                    )}
                                >
                                    <item.icon
                                        aria-hidden="true"
                                        className="size-5"
                                    />
                                </Link>
                            </TooltipTrigger>
                            <TooltipContent side="right">
                                {item.title}
                            </TooltipContent>
                        </Tooltip>
                    ))}
                </div>

                <Tooltip>
                    <TooltipTrigger asChild>
                        <Link
                            href={appearanceHref}
                            prefetch
                            aria-label="Tampilan"
                            aria-current={
                                isCurrentUrl(appearanceHref)
                                    ? 'page'
                                    : undefined
                            }
                            className={cn(
                                'sidebar-utility-button inline-flex size-10 shrink-0 items-center justify-center focus-visible:ring-2 focus-visible:ring-sidebar-ring focus-visible:outline-none active:scale-95',
                                isCurrentUrl(appearanceHref) &&
                                    'bg-primary text-primary-foreground',
                            )}
                        >
                            <Settings2 aria-hidden="true" className="size-5" />
                        </Link>
                    </TooltipTrigger>
                    <TooltipContent side="right">Tampilan</TooltipContent>
                </Tooltip>
            </nav>
        </aside>
    );
}
