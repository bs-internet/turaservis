import type { PropsWithChildren } from 'react';
import { InnerSidebarLayout } from '@/layouts/panel/inner-sidebar-layout';
import { cash, overview, receivables } from '@/routes/panel/reports';
import type { NavItem } from '@/types';

const items: NavItem[] = [
    { title: 'Özet', href: overview(), icon: null },
    { title: 'Kasa', href: cash(), icon: null },
    { title: 'Alacaklar', href: receivables(), icon: null },
];

/** Raporlar: dönem özeti, kasa (tahsilatlar) ve alacaklar. */
export default function PanelReportsLayout({ children }: PropsWithChildren) {
    return (
        <InnerSidebarLayout
            title="Raporlar"
            description="Ciro, tahsilat ve alacaklar"
            label="Raporlar"
            items={items}
            menuKey="panel.reports"
        >
            {children}
        </InnerSidebarLayout>
    );
}
