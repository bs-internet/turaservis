import { Link } from '@inertiajs/react';
import type { PropsWithChildren } from 'react';
import { PageHeader } from '@/components/panel/page';
import { useActiveNavHref } from '@/hooks/use-current-url';
import { useSectionItems } from '@/hooks/use-section-items';
import { cn, toUrl } from '@/lib/utils';
import type { NavItem } from '@/types';

/**
 * Bir menü grubunun sayfalarını ortak başlık ve iç kenar menüsüyle saran
 * düzen (Kullanıcılar, Tanımlamalar, Sistem Araçları…). Grubun bütün
 * sayfaları aynı iç menüyü gösterir.
 *
 * `menuKey` verilirse liste menü kaydından kurulur: o öğenin (ya da grubun)
 * alt öğeleri, modüllerin eklediği sayfalar ve `sidebar => false` olanlar dahil;
 * `items` yalnız menü kaydı yoksa kullanılır.
 */
export function InnerSidebarLayout({
    title,
    description,
    label,
    items: baseItems,
    menuKey,
    sort = false,
    children,
}: PropsWithChildren<{
    title: string;
    description: string;
    label: string;
    items: NavItem[];
    menuKey?: string;
    /** Öğeler ada göre sıralansın (Tanımlamalar). */
    sort?: boolean;
}>) {
    const fromMenu = useSectionItems(
        menuKey ?? '',
        baseItems,
        sort
            ? (a, b) =>
                  // Bölümün giriş sayfası (Genel Bakış) sıralamada da ilk kalır.
                  Number(b.key?.endsWith('.overview') ?? false) -
                      Number(a.key?.endsWith('.overview') ?? false) ||
                  a.title.localeCompare(b.title, 'tr')
            : undefined,
    );
    const items = menuKey ? fromMenu : baseItems;
    const activeHref = useActiveNavHref(items.map((item) => item.href));

    return (
        <div className="flex flex-1 flex-col">
            <PageHeader title={title} description={description} />

            <div className="flex flex-col gap-6 px-4 pt-5 pb-6 md:p-8 lg:flex-row lg:gap-10">
                {/*
                 * Telefonda sayfa sekmeleri gibi yatay kayan liste (alt çizgili);
                 * geniş ekranda solda bir kart içinde dikey liste (iç boşluksuz).
                 */}
                <aside className="-mx-4 lg:mx-0 lg:w-56 lg:shrink-0 lg:self-start lg:overflow-hidden lg:rounded-md lg:border lg:border-border/70 lg:bg-card lg:shadow-card">
                    <nav
                        className="flex [scrollbar-width:none] overflow-x-auto border-b px-4 lg:flex-col lg:divide-y lg:overflow-visible lg:border-b-0 lg:p-0 [&::-webkit-scrollbar]:hidden"
                        aria-label={label}
                    >
                        {items.map((item, index) => {
                            const active = toUrl(item.href) === activeHref;

                            return (
                                <Link
                                    key={`${toUrl(item.href)}-${index}`}
                                    href={item.href}
                                    prefetch
                                    aria-current={active ? 'page' : undefined}
                                    className={cn(
                                        'relative inline-flex h-11 shrink-0 items-center gap-2 px-3 text-sm whitespace-nowrap text-muted-foreground transition-colors hover:text-foreground lg:h-10 lg:px-4 lg:hover:bg-muted',
                                        active &&
                                            'font-semibold text-primary hover:text-primary lg:bg-accent lg:hover:bg-accent',
                                    )}
                                >
                                    {item.icon && (
                                        <item.icon className="size-4" />
                                    )}
                                    {item.title}
                                    {active && (
                                        <span
                                            aria-hidden
                                            className="absolute inset-x-3 -bottom-px h-0.5 rounded-full bg-primary lg:hidden"
                                        />
                                    )}
                                </Link>
                            );
                        })}
                    </nav>
                </aside>

                <div className="min-w-0 flex-1">
                    <section className="space-y-10">{children}</section>
                </div>
            </div>
        </div>
    );
}
