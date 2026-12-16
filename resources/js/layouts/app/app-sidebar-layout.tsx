import { AppContent } from '@/components/app-content';
import { AppShell } from '@/components/app-shell';
import { AppSidebar } from '@/components/app-sidebar';
import { AppSidebarHeader } from '@/components/app-sidebar-header';
import { BottomNav } from '@/components/bottom-nav';
import type { AppLayoutProps } from '@/types';

export default function AppSidebarLayout({ children }: AppLayoutProps) {
    return (
        <AppShell variant="sidebar">
            <AppSidebar />
            <AppContent
                variant="sidebar"
                className="min-w-0 overflow-x-clip px-4 pt-3 pb-28 md:px-5 md:pt-4 md:pb-5"
            >
                <AppSidebarHeader />
                <div className="flex flex-1 flex-col gap-6 pt-5">
                    {children}
                </div>
                <BottomNav />
            </AppContent>
        </AppShell>
    );
}
