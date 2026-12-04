import { AppShell } from '@/components/app-shell';
import { AppContent } from '@/components/panel/app-content';
import { AppFooter } from '@/components/panel/app-footer';
import { AppSidebarHeader } from '@/components/panel/app-sidebar-header';
import { SystemUpdateBanner } from '@/components/panel/system-update-banner';
import { AppSidebar } from '@/components/shell/app-sidebar';
import { MobileTabBar } from '@/components/shell/mobile-tab-bar';
import { dashboard } from '@/routes/panel';
import type { PanelLayoutProps } from '@/types';

export default function AppSidebarLayout({
    children,
    breadcrumbs = [],
}: PanelLayoutProps) {
    return (
        <AppShell variant="sidebar">
            <AppSidebar home={dashboard()} />
            {/* Telefonda alt çubuğun altında içerik kalmasın. */}
            <AppContent
                variant="sidebar"
                className="overflow-x-hidden pb-[calc(4rem+env(safe-area-inset-bottom))] md:pb-0"
            >
                <AppSidebarHeader breadcrumbs={breadcrumbs} />
                <SystemUpdateBanner />
                {children}
                <AppFooter />
            </AppContent>
            <MobileTabBar />
        </AppShell>
    );
}
