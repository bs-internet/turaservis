<?php

declare(strict_types=1);

namespace App\Support\Permissions;

/**
 * Yetki bağımlılıkları: bir işlemi yapabilmek için hangi ekranı da görebilmek
 * gerekir (ör. "Müşteriyi düzenle" → "Müşteri kartı"; "Müşteri kartı" →
 * "Müşteriler listesi"). Görev ekranı eksikleri gösterir ve kaydı reddeder;
 * yoksa ekranına giremediği bir işlemin yetkisini taşıyan görev oluşurdu.
 *
 * Kural rota adlarının düzeninden çıkar (route name = permission name); farklı
 * girişi olan işlemler aşağıda açıkça yazılır. Dönüş: listelerin listesi —
 * her iç listedeki alternatiflerden biri, bütün listeler için seçilmiş olmalı.
 * Yalnız gerçekten var olan yetkiler kullanılır; ad uydurulmaz. Hiçbir yetki
 * kendi bağımlılığı olamaz.
 */
final class PermissionRequirements
{
    /**
     * @param  list<string>  $known  tanımlı yetki adları
     * @return list<list<string>>
     */
    public static function for(string $name, array $known): array
    {
        if (! in_array($name, $known, true) || str_starts_with($name, 'panel.profile.') || $name === 'panel.dashboard') {
            return [];
        }

        $groups = self::own($name, $known);
        $overview = self::sectionOverview($name);

        // Bölüm giriş sayfası (Genel Ayarlar, Tanımlamalar, Sistem Araçları):
        // kenar çubuğundaki bölüm bağlantısı oraya açılır.
        if ($overview !== null && $overview !== $name && in_array($overview, $known, true) && ! in_array([$overview], $groups, true)) {
            $groups[] = [$overview];
        }

        return $groups;
    }

    /** Yetkinin ait olduğu bölümün giriş sayfası; bölümsüzse null. */
    private static function sectionOverview(string $name): ?string
    {
        return match (true) {
            str_starts_with($name, 'panel.settings.general.') => 'panel.settings.general.overview',
            str_starts_with($name, 'panel.settings.service.') => 'panel.settings.service.overview',
            str_starts_with($name, 'panel.reports.') => 'panel.reports.overview',
            str_starts_with($name, 'panel.tools.definitions.') => 'panel.tools.definitions.overview',
            str_starts_with($name, 'panel.tools.'), str_starts_with($name, 'panel.settings.extensions.') => 'panel.tools.overview',
            default => null,
        };
    }

    /**
     * @param  list<string>  $known
     * @return list<list<string>>
     */
    private static function own(string $name, array $known): array
    {

        $has = fn (string $permission): bool => in_array($permission, $known, true);
        $only = fn (array $groups): array => array_values(array_filter(array_map(
            fn (array $alternatives): array => array_values(array_filter($alternatives, fn (string $p): bool => $has($p) && $p !== $name)),
            $groups,
        ), fn (array $alternatives): bool => $alternatives !== []));

        $special = match ($name) {
            // Servis kaydı kendi menüsünden (seri no kutusu) açılır; liste şart değil.
            'panel.service.create' => [],
            'panel.service.store' => [['panel.service.create']],
            // Kayıt, listeden ya da müşteri / cihaz kartından açılır.
            'panel.service.show' => [['panel.service.index', 'panel.members.show', 'panel.equipment.show']],
            'panel.members.show' => [['panel.members.index', 'panel.service.show']],
            'panel.equipment.show' => [['panel.equipment.index', 'panel.members.show', 'panel.service.show']],
            // Formdan anında marka / kategori: kabul ya da cihaz formunun parçası.
            'panel.equipment.quick.brand', 'panel.equipment.quick.category' => [['panel.service.create', 'panel.equipment.edit', 'panel.equipment.create']],
            'panel.settings.permissions.discover' => [['panel.settings.permissions.index']],
            'panel.tools.cache.clear' => [['panel.tools.cache']],
            default => null,
        };

        if ($special !== null) {
            return $only($special);
        }

        // Servis kaydının bütün işlemleri (durum, kalem, tahsilat, fiş…) kaydı görmeyi ister.
        if (str_starts_with($name, 'panel.service.') && $name !== 'panel.service.index') {
            return $only([['panel.service.show']]);
        }

        // Müşteri kartındaki işlemler (yetkili, döküm, üyelik, e-posta…) kartı görmeyi ister.
        if (str_starts_with($name, 'panel.members.') && ! in_array($name, ['panel.members.index', 'panel.members.create', 'panel.members.store'], true)) {
            return $only([['panel.members.show']]);
        }

        $segments = explode('.', $name);
        $action = array_pop($segments);

        if ($action === 'index' || in_array($name, ['panel.tools.cache', 'panel.tools.activity'], true)) {
            return [];
        }

        // Kardeş rotalardan: store → create, update → edit, edit/show/create → index…
        while (count($segments) > 1) {
            $prefix = implode('.', $segments);
            $index = $prefix.'.index';
            $show = $prefix.'.show';
            $edit = $prefix.'.edit';
            $create = $prefix.'.create';

            if (in_array($action, ['restore', 'force-delete'], true) && $has($prefix.'.deleted')) {
                return $only([[$prefix.'.deleted']]);
            }

            if (in_array($action, ['show', 'edit', 'create', 'deleted'], true) && $has($index)) {
                return $only([[$index]]);
            }

            if ($action === 'store' && $has($create)) {
                return $only([[$create]]);
            }

            foreach ([$edit, $show, $index] as $candidate) {
                if ($has($candidate) && $candidate !== $name) {
                    return $only([[$candidate]]);
                }
            }

            array_pop($segments);
        }

        return [];
    }
}
