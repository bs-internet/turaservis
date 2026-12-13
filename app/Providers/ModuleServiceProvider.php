<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\User;
use App\Support\Hooks\HookManager;
use App\Support\Registry\MenuCounts;
use App\Support\Registry\MenuRegistry;
use App\Support\Registry\SearchRegistry;
use App\Support\Search\CoreSearchSources;
use Illuminate\Support\ServiceProvider;

/**
 * Modül altyapısının çekirdek sağlayıcısı.
 *
 * - Hook yöneticisini ve registry'leri singleton olarak bağlar.
 * - Çekirdeğin kendi menüsünü, tıpkı bir modül gibi, `{area}.menu.register`
 *   hook'una bağlayarak kaydeder (modüllere örnek teşkil eder).
 *
 * Modüller kendi provider'larında aynı hook'lara bağlanarak menü/yetki/rota
 * ekler. Hook callback'leri `register()` içinde kaydedilmelidir; böylece
 * çekirdek tetiklemeden (örn. rota yüklemesi) önce hazır olurlar.
 */
final class ModuleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // HookManager ve registry'ler burada bağlanmaz: sınıflarında #[Singleton]
        // var. Laravel paket (modül) provider'larını bootstrap/providers.php'den
        // ÖNCE kaydeder; modül register()'da hooks() çağırdığında bağlama henüz
        // yapılmamış olurdu ve buradaki singleton() modülün kancalarını silerdi.
        hooks()->action('panel.menu.register', $this->registerPanelMenu(...));
        hooks()->action('app.menu.register', $this->registerAppMenu(...));
        hooks()->action(SearchRegistry::HOOK, new CoreSearchSources);
    }

    public function registerPanelMenu(MenuRegistry $menu): void
    {
        // Gruplar: modüller aynı anahtarlarla kendi öğelerini araya ekler.
        // `home` başlıksızdır: Başlangıç menünün en üstünde tek başına durur.
        $menu->group('panel', 'home', '', 0);
        $menu->group('panel', 'platform', 'Servis', 10);
        $menu->group('panel', 'equipment', 'Cihazlar', 20);
        $menu->group('panel', 'settings', 'Ayarlar', 30);

        $menu->add('panel', 'home', [
            'key' => 'panel.dashboard',
            'title' => 'Başlangıç',
            'href' => route('panel.dashboard'),
            'icon' => 'layoutGrid',
            'mobile' => 'tab',
            'order' => 10,
        ]);

        $menu->add('panel', 'platform', [
            'key' => 'panel.service.create',
            'title' => 'Servis Kayıt',
            'href' => route('panel.service.create'),
            'icon' => 'clipboardCheck',
            'mobile' => 'primary',
            'permission' => 'panel.service.create',
            'order' => 20,
        ]);

        $menu->add('panel', 'platform', [
            'key' => 'panel.service.index',
            'title' => 'Servisler',
            'href' => route('panel.service.index'),
            'icon' => 'wrench',
            'mobile' => 'tab',
            'permission' => 'panel.service.index',
            'order' => 30,
            // Rozet: serviste olan (kapanmamış) kayıt sayısı.
            'count' => fn (?User $user): ?int => MenuCounts::openServices($user),
        ]);

        $menu->add('panel', 'platform', [
            'key' => 'panel.members.index',
            'title' => 'Müşteriler',
            'href' => route('panel.members.index'),
            'icon' => 'contact',
            'mobile' => 'tab',
            'permission' => 'panel.members.index',
            'order' => 40,
        ]);

        // Raporlar: tek kenar çubuğu bağlantısı, sayfalar iç menüde.
        $menu->add('panel', 'platform', [
            'key' => 'panel.reports',
            'title' => 'Raporlar',
            'href' => route('panel.reports.overview'),
            'icon' => 'chart',
            'permission' => 'panel.reports.overview',
            'order' => 50,
            'collapsible' => false,
            'items' => [
                ['key' => 'panel.reports.overview', 'title' => 'Özet', 'href' => route('panel.reports.overview'), 'icon' => 'chart', 'permission' => 'panel.reports.overview', 'order' => 0],
                ['key' => 'panel.reports.cash', 'title' => 'Kasa', 'href' => route('panel.reports.cash'), 'icon' => 'wallet', 'permission' => 'panel.reports.cash', 'order' => 10],
                ['key' => 'panel.reports.receivables', 'title' => 'Alacaklar', 'href' => route('panel.reports.receivables'), 'icon' => 'coins', 'permission' => 'panel.reports.receivables', 'order' => 20],
            ],
        ]);

        $menu->add('panel', 'equipment', [
            'key' => 'panel.equipment.index',
            'title' => 'Cihazlar',
            'href' => route('panel.equipment.index'),
            'icon' => 'monitorSmartphone',
            'permission' => 'panel.equipment.index',
            'order' => 10,
        ]);

        $menu->add('panel', 'equipment', [
            'key' => 'panel.equipment.categories.index',
            'title' => 'Kategoriler',
            'href' => route('panel.equipment.categories.index'),
            'icon' => 'folderTree',
            'permission' => 'panel.equipment.categories.index',
            'order' => 20,
        ]);

        $menu->add('panel', 'equipment', [
            'key' => 'panel.equipment.brands.index',
            'title' => 'Markalar',
            'href' => route('panel.equipment.brands.index'),
            'icon' => 'tags',
            'permission' => 'panel.equipment.brands.index',
            'order' => 30,
        ]);

        $menu->add('panel', 'equipment', [
            'key' => 'panel.equipment.accessories.index',
            'title' => 'Aksesuarlar',
            'href' => route('panel.equipment.accessories.index'),
            'icon' => 'package',
            'permission' => 'panel.equipment.accessories.index',
            'order' => 40,
        ]);

        $menu->add('panel', 'settings', [
            'key' => 'panel.settings.general',
            'title' => 'Genel Ayarlar',
            'href' => route('panel.settings.general.overview'),
            'icon' => 'bolt',
            'permission' => 'panel.settings.general.overview',
            'order' => 10,
            // Bölüm: alt sayfalar iç menüde ve giriş sayfasında kart olarak
            // (açıklama kartta yazar).
            'collapsible' => false,
            'items' => [
                ['key' => 'panel.settings.general.overview', 'title' => 'Genel Bakış', 'href' => route('panel.settings.general.overview'), 'permission' => 'panel.settings.general.overview', 'order' => 0],
                ['key' => 'panel.settings.general.edit', 'title' => 'Genel', 'href' => route('panel.settings.general.edit'), 'icon' => 'settings', 'description' => 'Panelin adı, sloganı, logoları ve varsayılan tanımlar.', 'permission' => 'panel.settings.general.edit', 'order' => 10],
                ['key' => 'panel.settings.general.business.edit', 'title' => 'Kurumsal Bilgiler', 'href' => route('panel.settings.general.business.edit'), 'icon' => 'building', 'description' => 'Fişte, takip sayfasında ve e-postalarda çıkan firma bilgileri.', 'permission' => 'panel.settings.general.business.edit', 'order' => 20],
                ['key' => 'panel.settings.general.notifications.edit', 'title' => 'Müşteri Bildirimleri', 'href' => route('panel.settings.general.notifications.edit'), 'icon' => 'mail', 'description' => 'Kabulde, hazırda ve teslimde müşteriye giden e-postalar.', 'permission' => 'panel.settings.general.notifications.edit', 'order' => 30],
                ['key' => 'panel.settings.general.integrations.index', 'title' => 'Entegrasyonlar', 'href' => route('panel.settings.general.integrations.index'), 'icon' => 'plug', 'description' => 'Eklentilerin bağlandığı dış servislerin ayarları.', 'permission' => 'panel.settings.general.integrations.index', 'order' => 40],
                ['key' => 'panel.settings.general.backup.edit', 'title' => 'Yedekleme', 'href' => route('panel.settings.general.backup.edit'), 'icon' => 'database', 'description' => 'Günlük veritabanı yedeği ve e-postayla gönderimi.', 'permission' => 'panel.settings.general.backup.edit', 'order' => 50],
            ],
        ]);

        // Servis Tanımları: servis akışının ayarları ve tanımları. Garanti,
        // teklif gibi modüller kendi tanım sayfalarını buraya `child()` ile ekler.
        $menu->add('panel', 'settings', [
            'key' => 'panel.settings.service',
            'title' => 'Servis Tanımları',
            'href' => route('panel.settings.service.overview'),
            'icon' => 'wrench',
            'permission' => 'panel.settings.service.overview',
            'order' => 15,
            'collapsible' => false,
            'items' => [
                ['key' => 'panel.settings.service.overview', 'title' => 'Genel Bakış', 'href' => route('panel.settings.service.overview'), 'permission' => 'panel.settings.service.overview', 'order' => 0],
                ['key' => 'panel.settings.service.settings.edit', 'title' => 'Servis Ayarları', 'href' => route('panel.settings.service.settings.edit'), 'icon' => 'settings', 'description' => 'Servis numarası biçimi ve arıza tespiti kuralı.', 'permission' => 'panel.settings.service.settings.edit', 'order' => 10],
                ['key' => 'panel.settings.service.faults.index', 'title' => 'Tanımlı Arızalar', 'href' => route('panel.settings.service.faults.index'), 'icon' => 'clipboardList', 'description' => 'Kayıt açılırken seçilen arızalar; kategoriye özel olabilir.', 'permission' => 'panel.settings.service.faults.index', 'order' => 15],
                ['key' => 'panel.settings.service.damages.index', 'title' => 'Tanımlı Hasarlar', 'href' => route('panel.settings.service.damages.index'), 'icon' => 'shieldCheck', 'description' => 'Kabulde cihazın hâli için seçilen hasarlar (ekran çizik, kasa ezik…).', 'permission' => 'panel.settings.service.damages.index', 'order' => 16],
                ['key' => 'panel.settings.service.checks.index', 'title' => 'Teslim Öncesi Kontrol', 'href' => route('panel.settings.service.checks.index'), 'icon' => 'clipboardCheck', 'description' => 'Kayıt "Hazır"a geçerken işaretlenen kontrol maddeleri; kategoriye özel olabilir.', 'permission' => 'panel.settings.service.checks.index', 'order' => 18],
                ['key' => 'panel.settings.service.prices.index', 'title' => 'Fiyat Listesi', 'href' => route('panel.settings.service.prices.index'), 'icon' => 'receipt', 'description' => 'Parça ve işçilik fiyatları; kalem eklerken seçilir, fiyat ve KDV kaleme gelir.', 'permission' => 'panel.settings.service.prices.index', 'order' => 12],
                ['key' => 'panel.settings.service.fields.index', 'title' => 'Özel Alanlar', 'href' => route('panel.settings.service.fields.index'), 'icon' => 'listChecks', 'description' => 'Müşteri, cihaz ve servis formlarına eklenen alanlar; cihaz alanı kategoriye özel olabilir.', 'permission' => 'panel.settings.service.fields.index', 'order' => 17],
                ['key' => 'panel.settings.service.statuses.index', 'title' => 'Servis Durumları', 'href' => route('panel.settings.service.statuses.index'), 'icon' => 'tags', 'description' => 'Servis akışındaki durumların adı ve rengi.', 'permission' => 'panel.settings.service.statuses.index', 'order' => 20],
            ],
        ]);

        $menu->add('panel', 'settings', [
            'key' => 'panel.tools.definitions',
            'title' => 'Tanımlamalar',
            'href' => route('panel.tools.definitions.overview'),
            'icon' => 'bookMarked',
            'permission' => 'panel.tools.definitions.overview',
            'order' => 20,
            'collapsible' => false,
            'items' => [
                [
                    'key' => 'panel.tools.definitions.overview',
                    'title' => 'Genel Bakış',
                    'href' => route('panel.tools.definitions.overview'),
                    'permission' => 'panel.tools.definitions.overview',
                    'order' => 0,
                ],
                [
                    'key' => 'panel.tools.definitions.languages.index',
                    'title' => 'Diller',
                    'icon' => 'languages',
                    'description' => 'Panelde ve belgelerde kullanılan diller.',
                    'href' => route('panel.tools.definitions.languages.index'),
                    'permission' => 'panel.tools.definitions.languages.index',
                    'order' => 20,
                ],
                [
                    'key' => 'panel.tools.definitions.countries.index',
                    'title' => 'Bölgeler',
                    'icon' => 'mapPin',
                    'description' => 'Ülke, il ve ilçeler; adres formları buradan seçer.',
                    'href' => route('panel.tools.definitions.countries.index'),
                    'permission' => 'panel.tools.definitions.countries.index',
                    'order' => 10,
                ],
                [
                    'key' => 'panel.tools.definitions.currencies.index',
                    'title' => 'Para Birimleri',
                    'icon' => 'coins',
                    'description' => 'Para birimleri ve tutar biçimi (ayraçlar).',
                    'href' => route('panel.tools.definitions.currencies.index'),
                    'permission' => 'panel.tools.definitions.currencies.index',
                    'order' => 30,
                ],
                [
                    'key' => 'panel.tools.definitions.taxes.index',
                    'title' => 'Vergi Oranları',
                    'icon' => 'percent',
                    'description' => 'İşlem kalemlerinde seçilen KDV oranları.',
                    'href' => route('panel.tools.definitions.taxes.index'),
                    'permission' => 'panel.tools.definitions.taxes.index',
                    'order' => 50,
                ],
                [
                    'key' => 'panel.tools.definitions.carriers.index',
                    'title' => 'Kargo Firmaları',
                    'icon' => 'truck',
                    'description' => 'Kargoyla gelen ve gönderilen cihazlarda seçilen firmalar, takip bağlantısı.',
                    'href' => route('panel.tools.definitions.carriers.index'),
                    'permission' => 'panel.tools.definitions.carriers.index',
                    'order' => 60,
                ],
            ],
        ]);

        // Etkinlik kayıtları ve önbellek aynı iç menüyü paylaşır (layouts/panel/tools).
        $menu->add('panel', 'settings', [
            'key' => 'panel.tools',
            'title' => 'Sistem Araçları',
            'href' => route('panel.tools.overview'),
            'icon' => 'activity',
            'permission' => 'panel.tools.overview',
            'order' => 40,
            'collapsible' => false,
            'items' => [
                [
                    'key' => 'panel.tools.overview',
                    'title' => 'Genel Bakış',
                    'href' => route('panel.tools.overview'),
                    'permission' => 'panel.tools.overview',
                    'order' => 0,
                ],
                [
                    'key' => 'panel.tools.activity',
                    'title' => 'Etkinlik Kayıtları',
                    'icon' => 'history',
                    'description' => 'Panelde kim, ne zaman, ne yaptı.',
                    'href' => route('panel.tools.activity'),
                    'permission' => 'panel.tools.activity',
                    'order' => 10,
                ],
                [
                    'key' => 'panel.tools.cache',
                    'title' => 'Önbellek Yönetimi',
                    'icon' => 'hardDrive',
                    'description' => 'Ayar, rota ve görünüm önbelleklerini temizleme.',
                    'href' => route('panel.tools.cache'),
                    'permission' => 'panel.tools.cache',
                    'order' => 20,
                ],
                [
                    'key' => 'panel.tools.extensions',
                    'title' => 'Eklentiler',
                    'icon' => 'blocks',
                    'description' => 'Kurulu eklentiler ve açma / kapama.',
                    'href' => route('panel.settings.extensions.index'),
                    'permission' => 'panel.settings.extensions.index',
                    'order' => 30,
                ],
            ],
        ]);

        $this->registerProfileMenu($menu, 'panel', 'settings');

        // REST API ve MCP anahtarları yalnız panel kullanıcılarında.
        $menu->child('panel', 'panel.profile', [
            'key' => 'panel.profile.api-tokens',
            'title' => 'API Anahtarları',
            'href' => route('panel.profile.api-tokens'),
            'order' => 45,
        ]);
    }

    public function registerAppMenu(MenuRegistry $menu): void
    {
        $menu->group('app', 'platform', '', 10);

        $menu->add('app', 'platform', [
            'key' => 'app.dashboard',
            'title' => 'Başlangıç',
            'href' => route('app.dashboard'),
            'icon' => 'layoutGrid',
            'mobile' => 'tab',
            'order' => 10,
        ]);

        $menu->add('app', 'platform', [
            'key' => 'app.services.index',
            'title' => 'Servislerim',
            'href' => route('app.services.index'),
            'icon' => 'wrench',
            'mobile' => 'tab',
            'order' => 20,
        ]);

        $menu->add('app', 'platform', [
            'key' => 'app.equipment.index',
            'title' => 'Cihazlarım',
            'href' => route('app.equipment.index'),
            'icon' => 'monitorSmartphone',
            'mobile' => 'tab',
            'order' => 30,
        ]);

        $menu->add('app', 'platform', [
            'key' => 'app.payments.index',
            'title' => 'Ödemelerim',
            'href' => route('app.payments.index'),
            'icon' => 'wallet',
            'order' => 35,
        ]);

        $menu->add('app', 'platform', [
            'key' => 'app.account',
            'title' => 'Hesabım',
            'href' => '#',
            'icon' => 'userRound',
            'order' => 40,
            'items' => [
                [
                    'key' => 'app.account.edit',
                    'title' => 'Hesabım',
                    'href' => route('app.account'),
                    'order' => 10,
                ],
            ],
        ]);

        $this->registerProfileMenu($menu, 'app', 'platform');
    }

    /**
     * Profil bölümü: sidebar'da görünmez (kullanıcı menüsünden açılır); bölümün
     * iç menüsü bu öğenin alt öğelerinden kurulur, modüller de ekleyebilir.
     */
    private function registerProfileMenu(MenuRegistry $menu, string $area, string $group): void
    {
        $menu->add($area, $group, [
            'key' => "{$area}.profile",
            'title' => 'Profil',
            'href' => route("{$area}.profile.edit"),
            'icon' => 'userRound',
            'order' => 1000,
            'sidebar' => false,
            'collapsible' => false,
            'items' => [
                ['key' => "{$area}.profile.edit", 'title' => 'Bilgilerim', 'href' => route("{$area}.profile.edit"), 'order' => 10],
                ['key' => "{$area}.profile.notifications", 'title' => 'Bildirimler', 'href' => route("{$area}.profile.notifications"), 'order' => 20],
                ['key' => "{$area}.profile.sessions", 'title' => 'Oturum Kayıtları', 'href' => route("{$area}.profile.sessions"), 'order' => 30],
                ['key' => "{$area}.profile.security", 'title' => 'Güvenlik', 'href' => route("{$area}.profile.security"), 'order' => 40],
                ['key' => "{$area}.profile.appearance.edit", 'title' => 'Tercihler', 'href' => route("{$area}.profile.appearance.edit"), 'order' => 50],
            ],
        ]);
    }
}
