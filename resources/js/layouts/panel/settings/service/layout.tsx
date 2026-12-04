import type { PropsWithChildren } from 'react';
import { InnerSidebarLayout } from '@/layouts/panel/inner-sidebar-layout';
import { overview } from '@/routes/panel/settings/service';
import { index as damages } from '@/routes/panel/settings/service/damages';
import { index as faults } from '@/routes/panel/settings/service/faults';
import { index as fields } from '@/routes/panel/settings/service/fields';
import { edit as settings } from '@/routes/panel/settings/service/settings';
import { index as statuses } from '@/routes/panel/settings/service/statuses';
import type { NavItem } from '@/types';

const items: NavItem[] = [
    { title: 'Genel Bakış', href: overview(), icon: null },
    { title: 'Servis Ayarları', href: settings(), icon: null },
    { title: 'Tanımlı Arızalar', href: faults(), icon: null },
    { title: 'Tanımlı Hasarlar', href: damages(), icon: null },
    { title: 'Özel Alanlar', href: fields(), icon: null },
    { title: 'Servis Durumları', href: statuses(), icon: null },
];

/** Servis Tanımları: servis akışının ayarları ve tanımları (modüller ekler). */
export default function PanelServiceDefinitionsLayout({
    children,
}: PropsWithChildren) {
    return (
        <InnerSidebarLayout
            title="Servis Tanımları"
            description="Servis numarası, akış kuralları ve durumlar"
            label="Servis Tanımları"
            items={items}
            menuKey="panel.settings.service"
        >
            {children}
        </InnerSidebarLayout>
    );
}
