import { Link, usePage } from '@inertiajs/react';
import { ChevronRight, TriangleAlert } from 'lucide-react';
import { createElement } from 'react';
import { resolveNavIcon } from '@/lib/navigation-icons';
import { cn } from '@/lib/utils';
import type { NavItem } from '@/types';

/** Kartın durum satırı (sunucu: OverviewController + `*.summaries` filtreleri). */
export type OverviewSummary = { text: string; warning: boolean };

/** Menü ağacında anahtarı verilen öğeyi bulur (her derinlikte). */
function findItem(items: NavItem[], key: string): NavItem | null {
    for (const item of items) {
        if (item.key === key) {
            return item;
        }

        const found = findItem(item.items ?? [], key);

        if (found) {
            return found;
        }
    }

    return null;
}

/**
 * Bölüm giriş sayfası (Genel Ayarlar, Tanımlamalar, Sistem Araçları): bölümün
 * alt sayfalarını (yetkiye göre süzülmüş `navigation`) kart olarak dizer.
 * Kartın açıklaması menü öğesinin `description`'ı, durum satırı sunucudan
 * menü anahtarıyla gelir; modülün `child()` ile eklediği sayfa kendiliğinden
 * kart olur.
 */
export function SectionOverview({
    sectionKey,
    summaries,
    sort = false,
}: {
    /** Kenar çubuğundaki bölüm öğesinin anahtarı; giriş sayfası `{key}.overview`. */
    sectionKey: string;
    summaries: Record<string, OverviewSummary>;
    /** true: kartlar ada göre (Tanımlamalar). */
    sort?: boolean;
}) {
    const { navigation } = usePage().props;
    const section = findItem(
        (navigation ?? []).flatMap((group) => group.items),
        sectionKey,
    );
    const items = (section?.items ?? []).filter(
        (item) => !item.key?.endsWith('.overview'),
    );

    if (sort) {
        items.sort((a, b) => a.title.localeCompare(b.title, 'tr'));
    }

    return (
        <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            {items.map((item) => {
                const icon = resolveNavIcon(item.icon);
                const summary = item.key ? summaries[item.key] : undefined;

                return (
                    <Link
                        key={item.key ?? item.title}
                        href={item.href}
                        prefetch
                        className="group flex flex-col gap-2 rounded-xl border bg-card p-4 text-card-foreground transition-colors hover:border-primary/40"
                    >
                        <div className="flex items-center gap-2.5">
                            {icon &&
                                createElement(icon, {
                                    className:
                                        'size-4 shrink-0 text-muted-foreground group-hover:text-primary',
                                })}
                            <span className="min-w-0 flex-1 font-medium">
                                {item.title}
                            </span>
                            <ChevronRight className="size-4 text-muted-foreground transition-transform group-hover:translate-x-0.5" />
                        </div>
                        {item.description && (
                            <p className="text-sm text-muted-foreground">
                                {item.description}
                            </p>
                        )}
                        {summary?.text && (
                            <p
                                className={cn(
                                    'mt-auto flex items-center gap-1.5 border-t pt-2.5 text-xs',
                                    summary.warning
                                        ? 'font-medium text-amber-700 dark:text-amber-400'
                                        : 'text-muted-foreground',
                                )}
                            >
                                {summary.warning && (
                                    <TriangleAlert className="size-3.5 shrink-0" />
                                )}
                                {summary.text}
                            </p>
                        )}
                    </Link>
                );
            })}
        </div>
    );
}
