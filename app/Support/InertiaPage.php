<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Inertia sayfasının Vite giriş yolu. Sayfa çekirdekte (`resources/js/pages`)
 * yoksa modüllerin (`config('turaservis.module_vendors')`) kendi `resources/js/pages`
 * klasörlerinde aranır (bkz. app.tsx `resolve`). Çekirdekte aynı yolda bir sayfa
 * varsa modülünkünün yerine o kullanılır (müşteriye özel tasarım).
 *
 * Yol `vendor/…` olarak döner: Vite `resolve.preserveSymlinks` ile çalışır, bu
 * yüzden geliştirmede symlink'li (path repository) modülün manifest anahtarı da
 * gerçek yol değil vendor yoludur; üretimde paket zaten vendor'daki kopyadır.
 */
final class InertiaPage
{
    public static function entry(string $component): string
    {
        $core = "resources/js/pages/{$component}.tsx";

        if (is_file(base_path($core))) {
            return $core;
        }

        foreach ((array) config('turaservis.module_vendors', ['bsinternet']) as $vendor) {
            foreach (glob(base_path("vendor/{$vendor}/turaservis-*/resources/js/pages/{$component}.tsx")) ?: [] as $file) {
                return str_replace('\\', '/', substr($file, strlen(base_path()) + 1));
            }
        }

        return $core;
    }
}
