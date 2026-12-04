import { GlobalSearch } from '@/components/panel/global-search';
import { ScanIntake } from '@/components/panel/scan-intake';
import { UserMenuContent } from '@/components/panel/user-menu-content';
import { TopBar } from '@/components/top-bar';
import { usePanelAuth } from '@/hooks/use-panel-auth';
import { dashboard } from '@/routes/panel';
import { notifications } from '@/routes/panel/profile';
import type { BreadcrumbItem as BreadcrumbItemType } from '@/types';

/**
 * Panelin üst çubuğu: menü düğmesi ve breadcrumb solda; eklenti düğmeleri,
 * bildirimler ve kullanıcı menüsü sağda (Bayi Yazılımı ile aynı düzen).
 */
export function AppSidebarHeader({
    breadcrumbs = [],
}: {
    breadcrumbs?: BreadcrumbItemType[];
}) {
    const { user } = usePanelAuth();

    return (
        <TopBar
            breadcrumbs={breadcrumbs}
            home={dashboard()}
            user={user}
            notificationsHref={notifications()}
            menu={user ? <UserMenuContent user={user} /> : null}
            search={
                <>
                    <ScanIntake />
                    <GlobalSearch />
                </>
            }
        />
    );
}
