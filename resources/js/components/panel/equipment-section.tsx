import type { ReactNode } from 'react';
import { LinkTabs } from '@/components/panel/link-tabs';
import { Page } from '@/components/panel/page';
import { useSectionItems } from '@/hooks/use-section-items';
import { index as equipmentIndex } from '@/routes/panel/equipment';
import { index as accessoriesIndex } from '@/routes/panel/equipment/accessories';
import { index as brandsIndex } from '@/routes/panel/equipment/brands';
import { index as categoriesIndex } from '@/routes/panel/equipment/categories';
import type { NavItem } from '@/types';

/** Menü kaydı yoksa kullanılan sekmeler. */
const fallback: NavItem[] = [
    { title: 'Cihazlar', href: equipmentIndex(), icon: null },
    { title: 'Kategoriler', href: categoriesIndex(), icon: null },
    { title: 'Markalar', href: brandsIndex(), icon: null },
    { title: 'Aksesuarlar', href: accessoriesIndex(), icon: null },
];

/** Sekme noktalarının rengi: menü anahtarına (ya da yedek sekmede ada) göre. */
const COLORS: Record<string, string> = {
    'panel.equipment.index': 'blue',
    'panel.equipment.categories.index': 'violet',
    'panel.equipment.brands.index': 'amber',
    'panel.equipment.accessories.index': 'teal',
    Cihazlar: 'blue',
    Kategoriler: 'violet',
    Markalar: 'amber',
    Aksesuarlar: 'teal',
};

/**
 * Cihazlar bölümü (Cihazlar, Kategoriler, Markalar, Aksesuarlar): Servisler
 * sayfasıyla aynı düzen. Bantta "Cihazlar" başlığı, sayfanın açıklaması ve
 * eylemleri; altında bölümün sayfaları sekme olarak. Sekmeler menü kaydından
 * gelir (`equipment` grubu), modüllerin eklediği sayfalar da görünür.
 */
export function EquipmentSection({
    description,
    actions,
    children,
}: {
    description: ReactNode;
    actions?: ReactNode;
    children: ReactNode;
}) {
    // Sekmelerde simge yerine Servisler'deki gibi renkli nokta.
    const items = useSectionItems('equipment', fallback).map((item) => ({
        ...item,
        icon: null,
        color: COLORS[item.key ?? ''] ?? COLORS[item.title] ?? 'slate',
    }));

    return (
        <Page
            title="Cihazlar"
            description={description}
            actions={actions}
            tabs={
                <LinkTabs
                    items={items}
                    label="Cihazlar"
                    className="border-b-0"
                />
            }
        >
            {children}
        </Page>
    );
}
