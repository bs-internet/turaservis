import { createInertiaApp, router } from '@inertiajs/react';
import type { ResolvedComponent } from '@inertiajs/react';
import 'sonner/dist/styles.css';
import '@/extensions';
import { Toaster } from '@/components/ui/sonner';
import { TooltipProvider } from '@/components/ui/tooltip';
import { initializeTheme } from '@/hooks/use-appearance';
import AppAccountLayout from '@/layouts/app/account/layout';
import AppProfileLayout from '@/layouts/app/profile/layout';
import AppLayout from '@/layouts/app-layout';
import AuthLayout from '@/layouts/auth-layout';
import PanelProfileLayout from '@/layouts/panel/profile/layout';
import PanelGeneralLayout from '@/layouts/panel/settings/general/layout';
import PanelServiceDefinitionsLayout from '@/layouts/panel/settings/service/layout';
import PanelUsersLayout from '@/layouts/panel/settings/users/layout';
import PanelDefinitionsLayout from '@/layouts/panel/tools/definitions/layout';
import PanelToolsLayout from '@/layouts/panel/tools/layout';
import PanelLayout from '@/layouts/panel-layout';

const appName = import.meta.env.VITE_APP_NAME || 'Tura Servis';

// Yazma isteği (kaydet, işleme al, durum değiştir…) bitince önceden yüklenmiş
// (prefetch) sayfalar atılır; yoksa başka sekmeye geçince eski hâl görünür.
router.on('finish', (event) => {
    const { visit } = event.detail;

    if (visit.method !== 'get' && visit.completed) {
        router.flushAll();
    }
});

createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    // Sayfalar iki kökten çözülür: çekirdeğin pages/'ı ve modüllerin kendi
    // paketleri. Modül .tsx'leri host'a kopyalanmaz; buradan taranır. Her iki
    // glob da statik literaldir (import.meta.glob değişken kabul etmez); '*'
    // bütün Tura Servis modüllerini karşılar.
    //
    // Kural: modül sayfayı servis edileceği yola koyar —
    // vendor/bsinternet/turaservis-servis/resources/js/pages/panel/records/index.tsx  →  'panel/records/index'
    //
    // Bu resolve verildiği için @inertiajs/vite kendi çözücüsünü enjekte etmez.
    resolve: async (name: string): Promise<ResolvedComponent> => {
        const pages = {
            ...import.meta.glob('./pages/**/*.tsx'),
            ...import.meta.glob(
                '../../vendor/bsinternet/turaservis-*/resources/js/pages/**/*.tsx',
            ),
        };

        const loader =
            pages[`./pages/${name}.tsx`] ??
            pages[
                Object.keys(pages).find((key) =>
                    key.endsWith(`/resources/js/pages/${name}.tsx`),
                ) ?? ''
            ];

        if (!loader) {
            throw new Error(`Page not found: ${name}`);
        }

        return ((await loader()) as { default: ResolvedComponent }).default;
    },
    layout: (name) => {
        switch (true) {
            case name === 'welcome':
            case name === 'error':
            case name.startsWith('install/'):
            case name.startsWith('tracking/'):
                return null;
            case name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('app/profile/'):
                return [AppLayout, AppProfileLayout];
            case name.startsWith('app/account/'):
                return [AppLayout, AppAccountLayout];
            case name.startsWith('app/'):
                return [AppLayout];
            case name.startsWith('panel/profile/'):
                return [PanelLayout, PanelProfileLayout];
            case name.startsWith('panel/settings/general/'):
                return [PanelLayout, PanelGeneralLayout];
            case name.startsWith('panel/settings/service/'):
                return [PanelLayout, PanelServiceDefinitionsLayout];
            case name.startsWith('panel/settings/users/'):
            case name.startsWith('panel/settings/roles/'):
            case name.startsWith('panel/settings/permissions/'):
                return [PanelLayout, PanelUsersLayout];
            case name === 'panel/tools/overview':
            case name.startsWith('panel/tools/activity/'):
            case name.startsWith('panel/tools/cache/'):
            case name.startsWith('panel/settings/extensions/'):
                return [PanelLayout, PanelToolsLayout];
            case name.startsWith('panel/tools/definitions/'):
                return [PanelLayout, PanelDefinitionsLayout];
            case name.startsWith('panel/'):
                return [PanelLayout];
            default:
                return AppLayout;
        }
    },
    strictMode: true,
    withApp(app) {
        return (
            <TooltipProvider delayDuration={0}>
                {app}
                <Toaster />
            </TooltipProvider>
        );
    },
    progress: {
        color: '#4B5563',
    },
});

// This will set light / dark mode on load...
initializeTheme();
