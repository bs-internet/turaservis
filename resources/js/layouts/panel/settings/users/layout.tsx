import type { PropsWithChildren } from 'react';
import { InnerSidebarLayout } from '@/layouts/panel/inner-sidebar-layout';
import { index as permissionsIndex } from '@/routes/panel/settings/permissions';
import { index as rolesIndex } from '@/routes/panel/settings/roles';
import {
    create as usersCreate,
    index as usersIndex,
} from '@/routes/panel/settings/users';
import type { NavItem } from '@/types';

const items: NavItem[] = [
    { title: 'Kullanıcılar', href: usersIndex(), icon: null },
    { title: 'Kullanıcı Ekle', href: usersCreate(), icon: null },
    { title: 'Görevler', href: rolesIndex(), icon: null },
    { title: 'Yetkiler', href: permissionsIndex(), icon: null },
];

/** Kullanıcılar, görevler ve yetkiler sayfaları: ortak iç menü. */
export default function PanelUsersLayout({ children }: PropsWithChildren) {
    return (
        <InnerSidebarLayout
            title="Kullanıcı Yönetimi"
            description="Panel kullanıcılarını, görevlerini ve yetkilerini yönetin"
            label="Kullanıcı Yönetimi"
            items={items}
            menuKey="panel.settings.users"
        >
            {children}
        </InnerSidebarLayout>
    );
}
