import type { InertiaLinkProps } from '@inertiajs/react';
import { Link } from '@inertiajs/react';
import { Bell, ChevronDown } from 'lucide-react';
import type { ReactNode } from 'react';
import { Breadcrumbs } from '@/components/breadcrumbs';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { SidebarTrigger } from '@/components/ui/sidebar';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { useBranding } from '@/hooks/use-branding';
import { useInitials } from '@/hooks/use-initials';
import { Slot } from '@/lib/extensions';
import type { BreadcrumbItem } from '@/types';

/**
 * Panel ve üye alanının ortak üst çubuğu. Telefonda: marka ikonu ve işletme adı
 * solda, arama ve kullanıcı sağda (gezinme alt çubukta). Geniş ekranda: menü
 * düğmesi + breadcrumb solda; arama, modül düğmeleri (`top-bar.actions`),
 * bildirimler ve kullanıcı menüsü sağda. Kaydırınca üstte kalır.
 */
export function TopBar({
    breadcrumbs = [],
    home,
    user,
    notificationsHref,
    menu,
    search,
}: {
    breadcrumbs?: BreadcrumbItem[];
    /** Telefonda marka ikonunun gittiği adres (alanın başlangıcı). */
    home: NonNullable<InertiaLinkProps['href']>;
    user: { name: string; email: string; avatar?: string | null } | null;
    notificationsHref: NonNullable<InertiaLinkProps['href']>;
    menu: ReactNode;
    /** Genel arama düğmesi (panel). */
    search?: ReactNode;
}) {
    const getInitials = useInitials();
    const branding = useBranding();

    return (
        <header className="sticky top-0 z-20 flex h-14 shrink-0 items-center gap-2 border-b bg-card/95 px-3 backdrop-blur supports-[backdrop-filter]:bg-card/85 md:h-16 md:gap-3 md:px-6 print:hidden">
            <SidebarTrigger className="-ml-1 hidden md:inline-flex" />
            <Link
                href={home}
                className="shrink-0 md:hidden"
                aria-label={branding.name}
            >
                <img
                    src={branding.favicon}
                    alt=""
                    className="size-8 rounded-lg object-contain"
                />
            </Link>
            {/* Sayfa adı içerikte büyük başlık olarak var; burada işletme adı. */}
            <span className="min-w-0 truncate text-sm font-semibold md:hidden">
                {branding.name}
            </span>
            <div className="hidden min-w-0 flex-1 md:block">
                <Breadcrumbs breadcrumbs={breadcrumbs} />
            </div>

            <div className="ml-auto flex items-center gap-1">
                {search}

                {/* Modüllerin düğmeleri (ör. vitrin: "Mağazayı aç") */}
                <Slot name="top-bar.actions" />

                <Tooltip>
                    <TooltipTrigger asChild>
                        <Button
                            variant="ghost"
                            size="icon"
                            className="hidden sm:inline-flex"
                            asChild
                        >
                            <Link href={notificationsHref}>
                                <Bell />
                                <span className="sr-only">Bildirimler</span>
                            </Link>
                        </Button>
                    </TooltipTrigger>
                    <TooltipContent>Bildirimler</TooltipContent>
                </Tooltip>

                {user && (
                    <DropdownMenu>
                        <DropdownMenuTrigger asChild>
                            <Button
                                variant="ghost"
                                className="ml-1 h-10 gap-2 px-2"
                            >
                                <Avatar className="size-8">
                                    <AvatarImage
                                        src={user.avatar ?? undefined}
                                        alt={user.name}
                                    />
                                    <AvatarFallback className="bg-primary/10 text-xs font-semibold text-primary">
                                        {getInitials(user.name)}
                                    </AvatarFallback>
                                </Avatar>
                                <span className="hidden max-w-40 truncate text-sm font-medium md:inline">
                                    {user.name}
                                </span>
                                <ChevronDown className="hidden size-4 text-muted-foreground md:inline" />
                            </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent
                            align="end"
                            className="w-60 rounded-lg"
                        >
                            {menu}
                        </DropdownMenuContent>
                    </DropdownMenu>
                )}
            </div>
        </header>
    );
}
