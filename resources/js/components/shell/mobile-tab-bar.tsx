import { Link, usePage } from '@inertiajs/react';
import { Menu } from 'lucide-react';
import { createElement, useState } from 'react';
import type { ReactNode } from 'react';
import { ScanIntakeDialog } from '@/components/panel/scan-intake';
import { useSidebar } from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { resolveNavIcon } from '@/lib/navigation-icons';
import { cn, toUrl } from '@/lib/utils';
import type { NavItem } from '@/types';

type Tab = { key: string; title: string; href: string; icon: NavItem['icon'] };

/** Menü adresi yolu; alt öğeli bir başlık ('#') ilk alt sayfasına gider. */
function pathOf(item: NavItem): string {
    const href = toUrl(item.href) !== '#' ? item.href : item.items?.[0]?.href;
    const raw = href ? toUrl(href) : '#';

    return raw.startsWith('http') ? new URL(raw).pathname : raw;
}

function TabIcon({
    icon,
    className,
}: {
    icon: NavItem['icon'];
    className?: string;
}) {
    const resolved = resolveNavIcon(icon);

    return resolved ? createElement(resolved, { className }) : null;
}

/**
 * Telefonun alt çubuğu. Sekmeler menü kaydından gelir (`mobile => 'tab'`),
 * ortadaki büyük düğme ana eylemdir (`mobile => 'primary'`, ör. Servis Kayıt);
 * en sağdaki "Menü" kenar menüyü çekmece olarak açar.
 */
/** Ana düğme: bağlantı ya da (Servis Kayıt) seri no kutusunu açan düğme. */
function PrimaryAction({
    href,
    scan,
    onScan,
    className,
    children,
}: {
    href: string;
    scan: boolean;
    onScan: () => void;
    className: string;
    children: ReactNode;
}) {
    return scan ? (
        <button type="button" onClick={onScan} className={className}>
            {children}
        </button>
    ) : (
        <Link href={href} prefetch className={className}>
            {children}
        </Link>
    );
}

export function MobileTabBar() {
    const { navigation = [] } = usePage().props;
    const { currentUrl } = useCurrentUrl();
    const { setOpenMobile, openMobile } = useSidebar();
    // Panelin "Servis Kayıt" ana düğmesi önce seri no kutusunu açar.
    const [intakeOpen, setIntakeOpen] = useState(false);

    const items = navigation
        .flatMap((group) => group.items)
        .filter((item) => item.sidebar !== false && item.mobile);
    const toTab = (item: NavItem): Tab => ({
        key: item.key ?? item.title,
        title: item.title,
        href: pathOf(item),
        icon: item.icon,
    });
    const primary = items.find((item) => item.mobile === 'primary');
    const tabs = items
        .filter((item) => item.mobile === 'tab')
        .slice(0, primary ? 3 : 4)
        .map(toTab);

    // Etkin sekme: en uzun eşleşen yol. Alanın kökü (/panel, /app) yalnız
    // kendisinde etkin; yoksa her sayfada Başlangıç yanardı.
    const all = [...tabs, ...(primary ? [toTab(primary)] : [])];
    const active = all.reduce<string | null>((best, tab) => {
        const isRoot = tab.href.split('/').filter(Boolean).length <= 1;
        const matches =
            currentUrl === tab.href ||
            (!isRoot && currentUrl.startsWith(`${tab.href}/`));

        return matches && tab.href.length > (best?.length ?? 0)
            ? tab.href
            : best;
    }, null);

    const slots: (Tab | 'primary' | 'menu')[] = [...tabs, 'menu'];

    if (primary) {
        slots.splice(Math.floor(slots.length / 2), 0, 'primary');
    }

    return (
        <nav
            aria-label="Hızlı gezinme"
            className="fixed inset-x-0 bottom-0 z-30 border-t bg-card/95 pb-safe backdrop-blur supports-[backdrop-filter]:bg-card/85 md:hidden print:hidden"
        >
            <ul
                className="grid h-16"
                style={{ gridTemplateColumns: `repeat(${slots.length}, 1fr)` }}
            >
                {slots.map((slot) => {
                    if (slot === 'menu') {
                        return (
                            <li key="menu">
                                <button
                                    type="button"
                                    onClick={() => setOpenMobile(!openMobile)}
                                    aria-expanded={openMobile}
                                    className="relative flex h-full w-full flex-col items-center justify-center gap-1 text-[11px] font-medium text-muted-foreground"
                                >
                                    <Menu className="size-5" />
                                    Menü
                                </button>
                            </li>
                        );
                    }

                    if (slot === 'primary' && primary) {
                        const tab = toTab(primary);

                        return (
                            <li key={tab.key} className="flex justify-center">
                                <PrimaryAction
                                    href={tab.href}
                                    scan={
                                        primary.key === 'panel.service.create'
                                    }
                                    onScan={() => setIntakeOpen(true)}
                                    className="flex -translate-y-3 flex-col items-center gap-1 text-[11px] font-semibold text-foreground"
                                >
                                    <span
                                        className={cn(
                                            'flex size-13 items-center justify-center rounded-2xl bg-primary text-primary-foreground shadow-[0_8px_20px_-6px] ring-4 shadow-primary/60 ring-background transition-transform active:scale-95',
                                            active === tab.href &&
                                                'ring-primary/25',
                                        )}
                                    >
                                        <TabIcon
                                            icon={tab.icon}
                                            className="size-6"
                                        />
                                    </span>
                                    <span className="max-w-full truncate px-1">
                                        {tab.title}
                                    </span>
                                </PrimaryAction>
                            </li>
                        );
                    }

                    const tab = slot as Tab;
                    const isActive = active === tab.href;

                    return (
                        <li key={tab.key}>
                            <Link
                                href={tab.href}
                                prefetch
                                aria-current={isActive ? 'page' : undefined}
                                className={cn(
                                    'relative flex h-full flex-col items-center justify-center gap-1 text-[11px] font-medium text-muted-foreground transition-colors',
                                    isActive && 'text-primary',
                                )}
                            >
                                {isActive && (
                                    <span
                                        aria-hidden
                                        className="absolute top-0 left-1/2 h-0.5 w-8 -translate-x-1/2 rounded-full bg-primary"
                                    />
                                )}
                                <TabIcon icon={tab.icon} className="size-5" />
                                <span className="max-w-full truncate px-1">
                                    {tab.title}
                                </span>
                            </Link>
                        </li>
                    );
                })}
            </ul>
            <ScanIntakeDialog open={intakeOpen} onOpenChange={setIntakeOpen} />
        </nav>
    );
}
