import { router } from '@inertiajs/react';
import { toast } from 'sonner';
import type { SearchSelectOption } from '@/components/search-select';
import { useCan, useIsSuperAdmin } from '@/hooks/use-permissions';
import {
    brand as quickBrand,
    category as quickCategory,
} from '@/routes/panel/equipment/quick';

/** Laravel'in XSRF-TOKEN çerezi (fetch ile POST için). */
function xsrfToken(): string {
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);

    return match ? decodeURIComponent(match[1]) : '';
}

async function quickCreate(
    url: string,
    name: string,
): Promise<SearchSelectOption | null> {
    try {
        const response = await fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-XSRF-TOKEN': xsrfToken(),
            },
            body: JSON.stringify({ name }),
        });

        const data = (await response.json().catch(() => null)) as
            (SearchSelectOption & { message?: string }) | null;

        if (!response.ok || data === null || !data.value) {
            toast.error(data?.message ?? 'Eklenemedi; tekrar deneyin.');

            return null;
        }

        toast.success(`“${data.label}” eklendi.`);

        return { value: data.value, label: data.label };
    } catch {
        toast.error('Eklenemedi; bağlantıyı kontrol edin.');

        return null;
    }
}

/**
 * Formlarda "listede yok, ekle" (SearchSelect `onCreate`): marka / kategori
 * formdan çıkmadan eklenir; aynı adda kayıt varsa o seçilir.
 */
export const createBrand = (name: string) =>
    quickCreate(quickBrand().url, name);

export const createCategory = (name: string) =>
    quickCreate(quickCategory().url, name);

/**
 * SearchSelect `onCreate` işleyicileri; yetkisi olmayana undefined (liste
 * yalnız seçim yapar, "ekle" satırı çıkmaz).
 */
export function useQuickCatalog(
    /** Eklenince yeniden istenecek sayfa prop'ları (ör. özet ekranı etiketleri). */
    reload: { brand?: string; category?: string } = {},
): {
    brand?: typeof createBrand;
    category?: typeof createCategory;
} {
    const superAdmin = useIsSuperAdmin();
    const canBrand = useCan('panel.equipment.quick.brand');
    const canCategory = useCan('panel.equipment.quick.category');

    const withReload =
        (create: typeof createBrand, prop?: string) => async (name: string) => {
            const option = await create(name);

            if (option && prop) {
                router.reload({ only: [prop] });
            }

            return option;
        };

    return {
        brand:
            superAdmin || canBrand
                ? withReload(createBrand, reload.brand)
                : undefined,
        category:
            superAdmin || canCategory
                ? withReload(createCategory, reload.category)
                : undefined,
    };
}
