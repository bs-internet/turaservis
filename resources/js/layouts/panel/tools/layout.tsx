import type { PropsWithChildren } from 'react';
import { InnerSidebarLayout } from '@/layouts/panel/inner-sidebar-layout';
import { index as extensions } from '@/routes/panel/settings/extensions';
import { activity, cache } from '@/routes/panel/tools';
import type { NavItem } from '@/types';

const items: NavItem[] = [
    { title: 'Etkinlik Kayıtları', href: activity(), icon: null },
    { title: 'Önbellek Yönetimi', href: cache(), icon: null },
    { title: 'Eklentiler', href: extensions(), icon: null },
];

/** Sistem araçları (etkinlik kayıtları, önbellek, eklentiler): ortak iç menü. */
export default function PanelToolsLayout({ children }: PropsWithChildren) {
    return (
        <InnerSidebarLayout
            title="Sistem Araçları"
            description="Etkinlikleri izleyin, önbelleği ve eklentileri yönetin"
            label="Sistem Araçları"
            items={items}
            menuKey="panel.tools"
        >
            {children}
        </InnerSidebarLayout>
    );
}
