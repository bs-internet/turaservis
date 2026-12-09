import type { Auth } from '@/types/auth';
import type { NavigationGroup } from '@/types/navigation';

export type Branding = {
    name: string;
    slogan: string | null;
    logo: string;
    logo_dark: string;
    favicon: string;
    version: string;
};

declare module '@inertiajs/core' {
    export interface PageProps {
        name: string;
        branding: Branding;
        auth: Auth;
        navigation: NavigationGroup[];
        /** Açık modül paketleri (ör. `bsinternet/turaservis-ekip`); bkz. lib/extensions.tsx. */
        modules: string[];
        /** Güncelleme adımları bekliyor (yalnız güncelleyebilecek kullanıcıya true). */
        systemUpdate: boolean;
        sidebarOpen: boolean;
        [key: string]: unknown;
    }
}
