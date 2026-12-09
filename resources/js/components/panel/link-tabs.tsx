import { Link } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';
import { StatusDot } from '@/components/panel/status-pill';
import { useActiveNavHref } from '@/hooks/use-current-url';
import { cn, toUrl } from '@/lib/utils';
import type { NavItem } from '@/types';

export type LinkTab = Omit<NavItem, 'icon'> & {
    icon?: LucideIcon | null;
    /** Sekme adının yanında gösterilen sayı (ör. not adedi). */
    count?: number | null;
    /** Servisler'deki durum sekmeleri gibi renkli nokta (StatusDot rengi). */
    color?: string;
};

/**
 * Sekme görünümünde sayfa bağlantıları: görünüm `Tabs` ile aynıdır ama her
 * sekme kendi adresi olan ayrı bir sayfadır (geri tuşu, paylaşılan bağlantı ve
 * yenileme aynı sekmede kalır). Mobilde yatay kaydırılır.
 */
export function LinkTabs({
    items,
    label,
    className,
}: {
    items: LinkTab[];
    label: string;
    className?: string;
}) {
    const activeHref = useActiveNavHref(items.map((item) => item.href));

    return (
        <nav
            aria-label={label}
            className={cn(
                '-mx-4 [scrollbar-width:none] overflow-x-auto border-b px-4 md:mx-0 md:px-0 [&::-webkit-scrollbar]:hidden',
                className,
            )}
        >
            <div className="flex w-max items-stretch gap-1">
                {items.map((item) => {
                    const active = toUrl(item.href) === activeHref;

                    return (
                        <Link
                            key={toUrl(item.href)}
                            href={item.href}
                            preserveScroll
                            prefetch
                            aria-current={active ? 'page' : undefined}
                            className={cn(
                                'relative inline-flex h-11 items-center justify-center gap-1.5 px-3 text-sm font-medium whitespace-nowrap text-muted-foreground transition-colors hover:text-foreground [&_svg]:size-4 [&_svg]:shrink-0',
                                active && 'font-semibold text-foreground',
                            )}
                        >
                            {item.icon && <item.icon />}
                            {item.color && <StatusDot color={item.color} />}
                            {item.title}
                            {item.count ? (
                                <span
                                    className={cn(
                                        'rounded-full bg-card px-1.5 text-xs text-muted-foreground tabular-nums shadow-xs',
                                        active && 'bg-primary/10 text-primary',
                                    )}
                                >
                                    {item.count}
                                </span>
                            ) : null}
                            {/* Etkin sekmenin alt çizgisi. */}
                            {active && (
                                <span
                                    aria-hidden
                                    className="absolute inset-x-3 -bottom-px h-0.5 rounded-full bg-primary"
                                />
                            )}
                        </Link>
                    );
                })}
            </div>
        </nav>
    );
}
