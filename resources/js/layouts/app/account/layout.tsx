import type { PropsWithChildren } from 'react';
import { InnerSidebarLayout } from '@/layouts/panel/inner-sidebar-layout';
import { account } from '@/routes/app';
import type { NavItem } from '@/types';

/** Menü kaydı yoksa kullanılan liste; asıl kaynak `app.account` bölümü. */
const fallbackItems: NavItem[] = [{ title: 'Hesabım', href: account() }];

export default function AppAccountLayout({ children }: PropsWithChildren) {
    return (
        <InnerSidebarLayout
            title="Hesabım"
            description="Hesap bilgilerinizi ve ayarlarınızı yönetin"
            label="Hesabım"
            items={fallbackItems}
            menuKey="app.account"
        >
            {children}
        </InnerSidebarLayout>
    );
}
