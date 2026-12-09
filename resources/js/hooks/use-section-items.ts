import { usePage } from '@inertiajs/react';
import { resolveNavIcon } from '@/lib/navigation-icons';
import { toUrl } from '@/lib/utils';
import type { NavItem } from '@/types';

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
 * Bölüm (iç) menüsü: `menuKey` öğesinin alt öğelerinden kurulur (MenuRegistry;
 * yetkiye göre süzülmüş, `sidebar => false` olanlar dahil). Böylece modüllerin
 * `child()` ile eklediği sayfalar iç menüde de görünür. Anahtar bir menü
 * grubunun anahtarıysa grubun öğeleri kullanılır (ör. Cihazlar grubu); alt
 * öğesi olmayan bölüm (tek sayfa) kendisini gösterir. Menü kaydı yoksa
 * `fallback` kullanılır.
 */
export function useSectionItems(
    menuKey: string,
    fallback: NavItem[] = [],
    sort?: (a: NavItem, b: NavItem) => number,
    options: { icons?: boolean } = {},
): NavItem[] {
    const { navigation } = usePage().props;
    const groups = navigation ?? [];
    const group = groups.find((candidate) => candidate.key === menuKey);
    const parent = group
        ? null
        : findItem(
              groups.flatMap((candidate) => candidate.items),
              menuKey,
          );

    const source = group
        ? group.items
        : parent?.items?.length
          ? parent.items
          : parent && toUrl(parent.href) !== '#'
            ? [parent]
            : null;

    const items = source?.length
        ? source.map((item) => ({
              key: item.key,
              title: item.title,
              // Menü adresleri mutlak gelir; etkin öğe eşleşmesi yol üzerinden yapılır.
              href: toUrl(item.href).replace(/^https?:\/\/[^/]+/, ''),
              icon: options.icons ? resolveNavIcon(item.icon) : null,
          }))
        : fallback;

    return sort ? [...items].sort(sort) : items;
}
