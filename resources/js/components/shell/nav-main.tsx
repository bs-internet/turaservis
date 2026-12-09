import { Link } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';
import { createElement } from 'react';
import type { ReactNode } from 'react';

import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuBadge,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarMenuSub,
    SidebarMenuSubButton,
    SidebarMenuSubItem,
    useSidebar,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { resolveNavIcon } from '@/lib/navigation-icons';
import type { NavItem } from '@/types';

// Icon string anahtarını Lucide bileşenine çözüp createElement ile render eder.
// (Bileşeni render sırasında bir değişkene atayıp <Icon /> yazmak react-hooks
// kuralını tetiklediği için createElement kullanılır.)
function renderNavIcon(icon: NavItem['icon']): ReactNode {
    const resolved = resolveNavIcon(icon);

    return resolved ? createElement(resolved) : null;
}

/**
 * Kenar menü logo mavisi; etkin öğe beyaz zeminde mavi yazı. Öğeler sıkı
 * tutulur ki menü olabildiğince kaydırmadan sığsın.
 */
const itemClass =
    'h-9 rounded-md font-medium text-sidebar-foreground/90 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground data-[active=true]:bg-sidebar-primary data-[active=true]:font-semibold data-[active=true]:text-sidebar-primary-foreground data-[active=true]:shadow-sm data-[active=true]:hover:bg-sidebar-primary data-[active=true]:hover:text-sidebar-primary-foreground';

const subItemClass =
    'h-8 text-sidebar-foreground/80 hover:bg-sidebar-accent hover:text-sidebar-accent-foreground data-[active=true]:bg-sidebar-primary data-[active=true]:font-semibold data-[active=true]:text-sidebar-primary-foreground';

/**
 * Kenar menünün bir grubu (panel ve üye alanı aynı bileşeni kullanır). Menü
 * `navigation` prop'undan (MenuRegistry) gelir: `sidebar === false` öğeler
 * gizlidir, `collapsible === false` öğeler düz bağlantıdır. Telefonda menü
 * çekmece olarak açılır; bir bağlantıya dokununca kapanır.
 */
export function NavMain({
    label = '',
    items = [],
}: {
    label?: string;
    items: NavItem[];
}) {
    const { isCurrentUrl } = useCurrentUrl();
    const { state, isMobile, setOpenMobile } = useSidebar();
    const isCollapsed = state === 'collapsed' && !isMobile;
    const close = () => {
        if (isMobile) {
            setOpenMobile(false);
        }
    };

    const isItemActive = (item: NavItem): boolean => {
        return item.isActive === true || isCurrentUrl(item.href);
    };

    // sidebar === false öğeler yalnız bölüm iç menüsünde kullanılır.
    const visible = items
        .filter((item) => item.sidebar !== false)
        .map((item) => ({
            ...item,
            items: item.items?.filter((child) => child.sidebar !== false),
        }));

    return (
        <SidebarGroup className="px-3 py-1">
            {label !== '' && (
                <SidebarGroupLabel className="h-7 text-xs font-medium text-sidebar-foreground/70">
                    {label}
                </SidebarGroupLabel>
            )}

            <SidebarMenu className="gap-px">
                {visible.map((item) => {
                    const hasChildren = item.items && item.items.length > 0;
                    const key = item.key ?? item.title;
                    const isActive =
                        isItemActive(item) ||
                        item.items?.some((subItem) => isItemActive(subItem)) ===
                            true;

                    // Bölüm öğesi (collapsible === false) düz bağlantıdır; alt
                    // sayfalardan birindeyken etkin görünür.
                    if (!hasChildren || item.collapsible === false) {
                        return (
                            <SidebarMenuItem key={key}>
                                <SidebarMenuButton
                                    asChild
                                    isActive={isActive}
                                    tooltip={{ children: item.title }}
                                    className={itemClass}
                                >
                                    <Link
                                        href={item.href}
                                        prefetch
                                        onClick={close}
                                    >
                                        {renderNavIcon(item.icon)}
                                        <span>{item.title}</span>
                                    </Link>
                                </SidebarMenuButton>
                                {item.count ? (
                                    <SidebarMenuBadge
                                        aria-label={`${item.count} bekleyen`}
                                        // Pasifte beyaz daire (mavi rakam); etkin
                                        // öğe beyaz olduğundan orada daire mavi.
                                        className={
                                            isActive
                                                ? 'rounded-full bg-sidebar text-white peer-hover/menu-button:text-white peer-data-[active=true]/menu-button:text-white'
                                                : 'rounded-full bg-white text-sidebar peer-hover/menu-button:text-sidebar'
                                        }
                                    >
                                        {item.count}
                                    </SidebarMenuBadge>
                                ) : null}
                            </SidebarMenuItem>
                        );
                    }

                    // Sidebar ikon moduna küçüldüğünde alt menüler yana açılan
                    // menü olarak gösterilir; aksi halde tekrar genişletmeden alt
                    // menülere erişilemezdi.
                    if (isCollapsed) {
                        return (
                            <SidebarMenuItem key={key}>
                                <DropdownMenu>
                                    <DropdownMenuTrigger asChild>
                                        <SidebarMenuButton
                                            isActive={isActive}
                                            tooltip={{ children: item.title }}
                                            className={itemClass}
                                        >
                                            {renderNavIcon(item.icon)}
                                            <span>{item.title}</span>
                                            <ChevronRight className="ml-auto" />
                                        </SidebarMenuButton>
                                    </DropdownMenuTrigger>
                                    <DropdownMenuContent
                                        side="right"
                                        align="start"
                                        className="min-w-48"
                                    >
                                        <DropdownMenuLabel>
                                            {item.title}
                                        </DropdownMenuLabel>
                                        <DropdownMenuSeparator />
                                        {item.items?.map((subItem) => (
                                            <DropdownMenuItem
                                                key={
                                                    subItem.key ?? subItem.title
                                                }
                                                asChild
                                            >
                                                <Link
                                                    href={subItem.href}
                                                    prefetch
                                                >
                                                    {subItem.title}
                                                </Link>
                                            </DropdownMenuItem>
                                        ))}
                                    </DropdownMenuContent>
                                </DropdownMenu>
                            </SidebarMenuItem>
                        );
                    }

                    return (
                        // Anahtar etkinlikle değişir: bölüme girince açılır,
                        // başka sayfaya geçince kapanır (açık kalmaz).
                        <Collapsible
                            key={`${key}-${isActive ? 'on' : 'off'}`}
                            asChild
                            defaultOpen={isActive}
                            className="group/collapsible"
                        >
                            <SidebarMenuItem>
                                <CollapsibleTrigger asChild>
                                    <SidebarMenuButton
                                        tooltip={{ children: item.title }}
                                        className={itemClass}
                                    >
                                        {renderNavIcon(item.icon)}
                                        <span>{item.title}</span>
                                        <ChevronRight className="ml-auto transition-transform duration-200 group-data-[state=open]/collapsible:rotate-90" />
                                    </SidebarMenuButton>
                                </CollapsibleTrigger>

                                <CollapsibleContent>
                                    <SidebarMenuSub className="my-0.5 border-sidebar-border">
                                        {item.items?.map((subItem) => (
                                            <SidebarMenuSubItem
                                                key={
                                                    subItem.key ?? subItem.title
                                                }
                                            >
                                                <SidebarMenuSubButton
                                                    asChild
                                                    isActive={isItemActive(
                                                        subItem,
                                                    )}
                                                    className={subItemClass}
                                                >
                                                    <Link
                                                        href={subItem.href}
                                                        prefetch
                                                        onClick={close}
                                                    >
                                                        <span>
                                                            {subItem.title}
                                                        </span>
                                                    </Link>
                                                </SidebarMenuSubButton>
                                            </SidebarMenuSubItem>
                                        ))}
                                    </SidebarMenuSub>
                                </CollapsibleContent>
                            </SidebarMenuItem>
                        </Collapsible>
                    );
                })}
            </SidebarMenu>
        </SidebarGroup>
    );
}
