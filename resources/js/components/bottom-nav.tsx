import { Link, usePage } from '@inertiajs/react';
import { ChartColumn, House, Inbox, Plus, Ticket } from 'lucide-react';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { cn, toUrl } from '@/lib/utils';
import { dashboard } from '@/routes';
import { index as adminReportsIndex } from '@/routes/admin/reports';
import {
    create as adminTicketsCreate,
    index as adminTicketsIndex,
} from '@/routes/admin/tickets';
import {
    create as ticketCreate,
    index as ticketsIndex,
} from '@/routes/tickets';
import type { Auth, SidebarNavItem } from '@/types';

/**
 * Navigasi bawah untuk ponsel: tiga tujuan utama per role.
 */
export function BottomNav() {
    const { auth } = usePage<{ auth: Auth }>().props;
    const { currentUrl } = useCurrentUrl();
    const isAdmin = auth.user.role === 'admin';

    const items: SidebarNavItem[] = isAdmin
        ? [
              {
                  title: 'Antrean',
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
                  matchPrefix: true,
              },
          ];

    return (
        <nav
            aria-label="Navigasi utama"
            className="fixed inset-x-4 bottom-4 z-40 grid grid-cols-3 gap-1 rounded-[24px] border border-white/80 bg-[var(--glass-panel-solid)] p-1.5 shadow-[0_12px_32px_-4px_rgb(15_23_42/0.12)] backdrop-blur-xl md:hidden dark:border-white/10"
            style={{
                paddingBottom: 'max(0.375rem, env(safe-area-inset-bottom))',
            }}
        >
            {items.map((item) => {
                const active = isItemActive(item, currentUrl);

                return (
                    <Link
                        key={item.title}
                        href={item.href}
                        prefetch
                        aria-current={active ? 'page' : undefined}
                        className={cn(
                            'flex min-h-12 flex-col items-center justify-center gap-0.5 rounded-[18px] text-[11px] font-medium transition-colors duration-200',
                            active
                                ? 'text-primary'
                                : 'text-meta hover:text-ink',
                        )}
                    >
                        {item.icon && (
                            <item.icon
                                aria-hidden="true"
                                className={cn(
                                    'size-5',
                                    active && 'text-primary',
                                )}
                            />
                        )}
                        <span>{item.title}</span>
                    </Link>
                );
            })}
        </nav>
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

    return (
        currentUrl.startsWith(`${target}/`) &&
        !currentUrl.startsWith(`${target}/create`)
    );
}
