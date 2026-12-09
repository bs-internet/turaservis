import type { PropsWithChildren } from 'react';
import { InnerSidebarLayout } from '@/layouts/panel/inner-sidebar-layout';
import { edit, overview } from '@/routes/panel/settings/general';
import { edit as business } from '@/routes/panel/settings/general/business';
import { index as integrations } from '@/routes/panel/settings/general/integrations';
import { edit as notifications } from '@/routes/panel/settings/general/notifications';
import type { NavItem } from '@/types';

const items: NavItem[] = [
    { title: 'Genel Bakış', href: overview(), icon: null },
    { title: 'Genel', href: edit(), icon: null },
    { title: 'Kurumsal Bilgiler', href: business(), icon: null },
    { title: 'Müşteri Bildirimleri', href: notifications(), icon: null },
    { title: 'Entegrasyonlar', href: integrations(), icon: null },
];

export default function PanelGeneralLayout({ children }: PropsWithChildren) {
    return (
        <InnerSidebarLayout
            title="Ayarlar"
            description="Panel kimliği, kurumsal bilgiler, bildirimler ve entegrasyonlar"
            label="Ayarlar"
            items={items}
            menuKey="panel.settings.general"
        >
            {children}
        </InnerSidebarLayout>
    );
}
