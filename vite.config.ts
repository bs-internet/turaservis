import inertia from '@inertiajs/vite';
import { wayfinder } from '@laravel/vite-plugin-wayfinder';
import tailwindcss from '@tailwindcss/vite';
import react from '@vitejs/plugin-react';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import { defineConfig } from 'vite';

export default defineConfig({
    resolve: {
        // Geliştirmede modüller vendor/bsinternet/turaservis-* altına symlink'lenir
        // (composer path repository). Symlink gerçek yola çözülürse modül dosyası
        // proje dışında kalır ve `@inertiajs/react` gibi paketler bulunamaz;
        // vendor yolu korunursa node_modules proje kökünden çözülür. Üretimde
        // paket gerçek kopyadır, etkisi yoktur.
        preserveSymlinks: true,
    },
    server: {
        fs: {
            // Modüller kardeş klasörlerde geliştirilir ve vendor/bsinternet/turaservis-* içine
            // symlink'lenir. Vite symlink'i gerçek yola çözdüğü için hedef proje
            // kökünün dışında kalır; okumaya izin verilmezse dev sunucu engeller.
            allow: ['..'],
        },
    },
    build: {
        rolldownOptions: {
            output: {
                // React tek bir parçada: paketleyici React'i zaman zaman birden çok
                // parçaya kopyalıyordu; iki kopya "Cannot read properties of null
                // (reading 'use')" ile sayfayı beyaz bırakır.
                codeSplitting: {
                    groups: [
                        {
                            name: 'react',
                            test: /[\\/]node_modules[\\/](react|react-dom|scheduler)[\\/]/,
                        },
                    ],
                },
            },
        },
    },
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.tsx'],
            refresh: true,
            fonts: [
                bunny('Plus Jakarta Sans', {
                    weights: [400, 500, 600],
                    // Türkçe harfler (ğ, ş, ı, İ) latin-ext'te.
                    subsets: ['latin', 'latin-ext'],
                }),
            ],
        }),
        inertia(),
        react({
            babel: {
                plugins: ['babel-plugin-react-compiler'],
            },
        }),
        tailwindcss(),
        wayfinder({
            formVariants: true,
        }),
    ],
});
