import type { PropsWithChildren } from 'react';
import { InnerSidebarLayout } from '@/layouts/panel/inner-sidebar-layout';
import { index as carriersIndex } from '@/routes/panel/tools/definitions/carriers';
import { index as countriesIndex } from '@/routes/panel/tools/definitions/countries';
import { index as currenciesIndex } from '@/routes/panel/tools/definitions/currencies';
import { index as languagesIndex } from '@/routes/panel/tools/definitions/languages';
import { index as taxesIndex } from '@/routes/panel/tools/definitions/taxes';
import type { NavItem } from '@/types';

// Alfabetik.
const items: NavItem[] = [
    { title: 'Bölgeler', href: countriesIndex(), icon: null },
    { title: 'Diller', href: languagesIndex(), icon: null },
    { title: 'Kargo Firmaları', href: carriersIndex(), icon: null },
    { title: 'Para Birimleri', href: currenciesIndex(), icon: null },
    { title: 'Vergi Oranları', href: taxesIndex(), icon: null },
];

export default function PanelDefinitionsLayout({
    children,
}: PropsWithChildren) {
    return (
        <InnerSidebarLayout
            title="Tanımlamalar"
            description="Sistem genelinde kullanılan tanımlama bilgilerini yönetin"
            label="Tanımlamalar"
            items={items}
            menuKey="panel.tools.definitions"
            sort
        >
            {children}
        </InnerSidebarLayout>
    );
}
