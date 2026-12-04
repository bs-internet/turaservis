import type { PropsWithChildren } from 'react';
import { InnerSidebarLayout } from '@/layouts/panel/inner-sidebar-layout';
import {
    edit,
    notifications,
    security,
    sessions,
} from '@/routes/panel/profile';
import { edit as editAppearance } from '@/routes/panel/profile/appearance';
import type { NavItem } from '@/types';

/** Menü kaydı yoksa kullanılan liste; asıl kaynak `panel.profile` bölümü. */
const fallbackItems: NavItem[] = [
    { title: 'Bilgilerim', href: edit() },
    { title: 'Bildirimler', href: notifications() },
    { title: 'Oturum Kayıtları', href: sessions() },
    { title: 'Güvenlik', href: security() },
    { title: 'Tercihler', href: editAppearance() },
];

export default function PanelProfileLayout({ children }: PropsWithChildren) {
    return (
        <InnerSidebarLayout
            title="Bilgilerim"
            description="Profil bilgilerinizi ve hesap ayarlarınızı yönetin"
            label="Profil"
            items={fallbackItems}
            menuKey="panel.profile"
        >
            {children}
        </InnerSidebarLayout>
    );
}
