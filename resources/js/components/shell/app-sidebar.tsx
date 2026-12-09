import type { InertiaLinkProps } from '@inertiajs/react';
import { usePage } from '@inertiajs/react';
import type { ComponentProps } from 'react';
import { BrandHeader } from '@/components/brand-header';
import { NavMain } from '@/components/shell/nav-main';
import {
    Sidebar,
    SidebarContent,
    SidebarHeader,
} from '@/components/ui/sidebar';

/**
 * Kenar menü (panel ve üye alanı ortak). Masaüstünde sabit mavi sütun,
 * telefonda alt çubuktaki "Menü" ile açılan çekmece. Kullanıcı menüsü üst
 * çubukta (TopBar); burada yalnız gezinme var.
 */
export function AppSidebar({
    home,
    ...props
}: ComponentProps<typeof Sidebar> & {
    home: NonNullable<InertiaLinkProps['href']>;
}) {
    const { navigation = [] } = usePage().props;

    return (
        <Sidebar collapsible="icon" {...props}>
            <SidebarHeader className="h-16 justify-center px-3">
                <BrandHeader href={home} />
            </SidebarHeader>

            <SidebarContent className="gap-0 pb-3">
                {navigation
                    // Yalnız görünür öğesi olan gruplar (sidebar => false öğeler bölüm menüsü içindir).
                    .filter((group) =>
                        group.items.some((item) => item.sidebar !== false),
                    )
                    .map((group) => (
                        <NavMain
                            key={group.key}
                            label={group.label}
                            items={group.items}
                        />
                    ))}
            </SidebarContent>
        </Sidebar>
    );
}
