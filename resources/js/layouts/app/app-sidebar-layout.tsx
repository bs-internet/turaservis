import { AppContent } from '@/components/app/app-content';
import { AppSidebarHeader } from '@/components/app/app-sidebar-header';
import { AppShell } from '@/components/app-shell';
import { AppSidebar } from '@/components/shell/app-sidebar';
import { MobileTabBar } from '@/components/shell/mobile-tab-bar';
import { dashboard } from '@/routes/app';
import type { AppLayoutProps } from '@/types';

export default function AppSidebarLayout({
    children,
    breadcrumbs = [],
}: AppLayoutProps) {
    return (
        <AppShell variant="sidebar">
            <AppSidebar home={dashboard()} />
            {/* Telefonda alt çubuğun altında içerik kalmasın. */}
            <AppContent
                variant="sidebar"
                className="overflow-x-hidden pb-[calc(4rem+env(safe-area-inset-bottom))] md:pb-0"
            >
                <AppSidebarHeader breadcrumbs={breadcrumbs} />
                {children}
            </AppContent>
            <MobileTabBar />
        </AppShell>
    );
}
