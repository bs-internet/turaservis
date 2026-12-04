# Tura Servis — Yeniden Yazım Planı

Durum: v2 · 2026-11-28 · Kod: `Herd/turaservis` (çekirdek), modüller `Herd/turaservis-*`
Site: **turaservis.com** · Market: **market.turaservis.com**

## 1. Kararlar

| Konu | Karar |
|---|---|
| Ürün | Servis işletmeleri için **çekirdek + modül** yapısında, kendi sunucusuna kurulan servis yönetim yazılımı |
| Bağımsız marka | **Tura Servis kendi markasıdır**; Bayi Yazılımı'nın altında ya da onun bir ürünü değildir. Bayi Yazılımı yalnız **teknik referanstır**: eklenti altyapısı oradaki örnekten uyarlanarak yazılır, ama ekranda, belgede, lisans metninde, atıfta, markette ve kodda (sınıf, config, komut, env adları) Bayi Yazılımı adı geçmez |
| Dağıtım | Kendi sunucusuna kurulan yazılım (Bayi Yazılımı'ndaki dağıtım yöntemi örnek alınır): çekirdek açık kaynak (AGPL-3.0-only + `EK-KOSULLAR.md`), modüller ayrı depolarda composer paketi, kurulum sihirbazı, panelden güncelleme, Eklentiler ekranı + uzak katalog |
| Market | Modüller **market.turaservis.com** üzerinden satılır ve indirilir; Eklentiler ekranı kataloğu `https://market.turaservis.com/modules.json` adresinden okur (`ModuleCatalog::URL`). Market Tura Servis'in kendi projesidir, bu planın kapsamı dışında |
| Marka | **turaservis.com**. Atıf: "Tura Servis altyapısıyla çalışır · © BS İnternet Hizmetleri", bağlantı turaservis.com. **Logo ve ikonlar** kullanıcı tarafından `Herd/turaservis/marka/` klasörüne yüklenir ve `public/turaservis.png`, `turaservis-beyaz.png`, `turaservis-ikon.png` olarak kullanılır (`Branding` varsayılanları, giriş ekranı, e-posta başlığı, favicon) |
| Eski kurulumlar | **Taşınmaz.** `yeni.turaservis.com` ve Desnet demosu için veri aktarımı yok; yeni sistem sıfırdan başlar |
| Ekran terimi | Kodda `equipment`, ekranda varsayılan **"Cihaz"** |
| Üye alanı (`/app`) | Yalnız **üyelik verilen müşterilerin** alanıdır; personel orada çalışmaz (§3.3) |
| Çekirdek | **Ücretsiz.** Tek kişinin çalıştığı servis işletmesi kabulden teslime kadar işini yürütebilir |
| Kullanıcı | Çekirdek **tek kullanıcı**dır. İkinci kişi = **Ekip** modülü |
| Satış | Modüller tek tek ve paket olarak satılır; bazı modüller ücretsizdir |
| Kod tabanı | Panel iskeleti + Bayi Yazılımı'ndaki eklenti altyapısı **örnek alınarak** Tura Servis adlarıyla yeniden kurulur. Eski turaservis (`Herd/turaservis-eski`) kod kaynağı değil, **davranış ve kural referansıdır**; seçilmiş genel parçalar elle taşınır (§4) |
| Paket adı | `bsinternet/turaservis-{anahtar}` · namespace `Bsinternet\Turaservis\{Ad}` · `module.json` `key` = `{anahtar}` (Türkçe: `ekip`, `bakim`, `yerinde`) |
| Komut ön eki | `turaservis:` (`turaservis:setup`, `turaservis:install`, `turaservis:uninstall`, `turaservis:update`, `turaservis:backup`) |
| Sektör | Çekirdek **genel "cihaz / ekipman"** dilinde. Hedefler: elektronik/küçük cihaz atölyesi, klima, kombi, asansör, beyaz eşya |
| Dil | Yalnız Türkçe (`tr`). Kod tanımlayıcıları İngilizce, yorumlar Türkçe |
| Bildirim | E-posta + uygulama içi. SMS plan dışı |

## 2. Mimari

### 2.1 Panel iskeletinden gelenler

Panel (`/panel`) + üye (`/app`) ikiliği, Fortify, Spatie permission (rota adı = yetki adı),
`BelongsToAccount`, event → listener yan etkileri, activitylog, medya, ayarlar, markalama,
Hook + Registry (`MenuRegistry`, `PermissionRegistry`), Wayfinder, shadcn.

### 2.2 Eklenti altyapısı (Bayi Yazılımı referans alınarak)

Aşağıdaki parçalar Bayi Yazılımı'ndaki karşılıklarına bakılarak yazılır; kopyalanan her dosyada
ad, config anahtarı (`config/turaservis.php`), env öneki (`TURASERVIS_*`), komut (`turaservis:`) ve metinler
Tura Servis'e çevrilir.

| Parça | Referans (Bayi Yazılımı'ndaki yeri) |
|---|---|
| Modül keşfi ve durumu | `app/Support/Modules/*` (`ModuleManifest`, `ModuleDiscovery`, `ModulePackageManifest`, `ModuleState`, `ModuleListeners`, `ModuleCatalog`) |
| Kurulum / kaldırma | `InstallModuleCommand`, `UninstallModuleCommand` → `turaservis:install` / `turaservis:uninstall` (bağımlılık sırası, çakışma kontrolü, `installed_modules`) |
| Eklentiler ekranı | Ayarlar → Eklentiler (aç/kapat, `storage/app/modules.json`, uzak katalog ertelenmiş prop) |
| Eklenti sayfaları | `App\Support\InertiaPage` + `config('turaservis.module_vendors')`: sayfalar `vendor/` altından çözülür, kopyalanmaz |
| Ekran slot'ları | `resources/js/extensions.ts` (`registerSlot` / `<Slot>` / `useHasSlot`) |
| Kurulum sihirbazı | `/kurulum`, `turaservis:setup`, `Installer`, `InstallState`, `Requirements`, `EnvironmentFile`, `EnsureInstalled` |
| Güncelleme | `turaservis:update` + panel uyarısı, `UpdateService` (yedek → migrate → bekleyen modüller → önbellek → `queue:restart`), `Turaservis::VERSION` |
| Yedek | `turaservis:backup` (zamanlanmış, şifreli zip e-postası) |
| Paylaşımlı hosting | `queue_via_scheduler` (cron yeter) |
| Hata bildirimi | `ErrorAlerts` |
| Güvenlik | CSP (`security.csp` kancası), güvenlik başlıkları |
| Seeder ayrımı | `CoreDataSeeder` (kullanıcısız temel veri + modüllerin `database.seed` kancası) / `SampleDataSeeder` / `DatabaseSeeder` (yalnız geliştirme, canlıda reddeder) |
| Lisans | `LICENSE` + `EK-KOSULLAR.md` (atıf: "Tura Servis altyapısıyla çalışır · © BS İnternet Hizmetleri") |

Modül keşfi yalnız `vendor/bsinternet/turaservis-*/module.json` yolunu tarar: aynı
`bsinternet` vendor'ındaki başka ürünlerin paketleri Tura Servis modülü sanılmasın.

### 2.3 Tek kullanıcı → Ekip geçişi

- Kurulum sihirbazı tek kullanıcıyı açar: **İşletme Sahibi**. Bu kullanıcı **Super Admin değildir**;
  çekirdeğin bütün yetkilerini **gerçek izin satırı** olarak taşıyan "Sahip" rolündedir.
  Böylece Ekip modülü geldiğinde aynı yetki modeli hiçbir şey değiştirmeden devam eder
  (eski sistemde Super Admin'in `Gate::before` kısa devresi menüyü bozuyordu).
- Çekirdekte **kullanıcı ekleme ekranı, Roller ekranı ve teknisyen ataması yoktur.** Tablolar
  çok kullanıcıya hazırdır; ekranları Ekip modülü getirir.
- Çekirdek ekranları yine **izin sorar** (`<Can>`, `useCan`, `holdsPermission`). Tek kullanıcıda hepsi
  açık görünür; Ekip kurulunca rol başına daralır. Rol adına göre dallanma yasaktır.
- Super Admin yalnız teknik/destek hesabıdır (isteğe bağlı, sihirbazda oluşturulmaz).

### 2.4 Çekirdeğin genişletme noktaları

Modüllerin çekirdeğe dokunmadan bağlanacağı yerler baştan tanımlanır:

| Kanca / Registry | Ne için | Kim kullanır |
|---|---|---|
| `{panel,app,web}.routes.register`, `{area}.menu.register`, `{area}.permissions.register` | Rota, menü, yetki | Hepsi |
| **Durum kaydı** (`ServiceStatusRegistry`) | Modül kendi durumunu ekler (ör. `awaiting_approval`), akıştaki yerini (`step`) bildirir | Teklif, Garanti, Parça Talebi, Kalite, Yerinde |
| **Geçiş koşulları** (`StatusTransitionRequirements`) | "Bu duruma geçmek için ..." kuralı ekler; ekran engeli sunucudan sorar | Ekip (atanmış teknisyen), Teklif (onay), Parça Talebi, Kalite |
| **Kapatma engelleri** (`closingBlocker`) | Açık uç listesi | Garanti, Parça Talebi, Teklif |
| `ExtensionRegistry` | Servis kaydına **sayfa sekmesi**, servis / cihaz / müşteri / takip / üye detayına **veri** (+ ön yüz yuvaları, müşteri kartına sekme), listeye **kolon / filtre / kapsam**, satıra **eylem** | Hepsi |
| Kabul formu alanları | Kabul isteğine dal ekler (garanti beyanı, hasar, getiren kişi, adres) | Garanti, Kabul Hasarı, Yerinde |
| Fiş bölümleri | Kabul/teslim fişine bölüm ekler | Garanti, Kabul Hasarı, Bakım |
| Takip sayfası bölümleri | `/takip` ekranına salt okunur bölüm, gerekiyorsa yazma ucu | Teklif (kodla onay), Yerinde (randevu) |
| Tutar kaynağı (`ServiceTotals`) | Borcun nereden okunacağı (kalemler / onaylanan teklif) | Teklif |
| Pano widget'ları, Başlarken adımları | Modül kendi widget'ını ve rehber adımını ekler | Hepsi |
| `IntegrationRegistry` | Dış servis ayarları (şifreli), Genel Ayarlar → Entegrasyonlar ekranı, `Integrations::config()` | Entegrasyon modülleri |
| `MemberAnonymizedEvent` | KVKK silme talebinde modül kendi kişisel verisini siler | Kişisel veri tutan modüller |
| `database.seed` | Modülün temel verisi | Sektör şablonları |

**Kural:** bir modülün ihtiyaç duyduğu genişletme noktası çekirdekte yoksa önce çekirdeğe
**genel** bir kanca eklenir, modül sonra yazılır. Çekirdek hiçbir modülü adıyla tanımaz.

## 3. Çekirdek kapsamı (ücretsiz)

### 3.1 Veri modeli

| Tablo | Özet |
|---|---|
| `customers` | Bireysel/kurumsal, E.164 telefon, e-posta, adres (il/ilçe), vergi no, not |
| `equipment_categories`, `equipment_brands` | Sade tanımlar (iç içe kategori) |
| `equipment` | Müşterinin cihazı/ekipmanı: kategori, marka, model, **seri no (isteğe bağlı, varsa normalize ve tekil)**, not. Ekranda "Cihaz" |
| `service_records` | Sıralı servis no, müşteri, cihaz, şikâyet, aksesuarlar (ad listesi), kabul notu, durum, teslim bilgisi, toplamlar (kuruş), `payable_amount` |
| `service_statuses` | Sistem kodlu durumlar: **Kabul edildi → İşlemde → Hazır → Teslim edildi**, **İptal**. Kabul edilen kayıt yalnız işleme alınır; işlem kalemi yalnız iş sürerken girilir; teslim yalnız Hazır kayıtta. Ad/renk düzenlenebilir, kod değişmez; modüller registry'den ekler |
| `service_status_changes` | Kim, ne zaman, hangi durumdan hangisine |
| `service_items` | İşlem ve parça kalemleri: tür, açıklama, adet, KDV hariç fiyat, KDV oranı (donar), tutarlar |
| `service_notes` | Servise düşülen notlar |
| `payments` | Tahsilat (nakit / kart / havale), servis bağı |
| `deliveries` | Teslim tutanağı: teslim alan, yakınlık, telefon, imza alanı (fişte) |
| `media` | Servis fotoğrafları (çekirdeğin medya sistemi) |
| `taxes`, `settings`, `document_sequences` | Vergi oranları, ayarlar, servis numarası sayacı |

### 3.2 Ekranlar

- **Pano:** büyük arama (servis no / seri no / telefon / müşteri), açık servisler, hazır bekleyenler, bu ayın özeti.
- **Servis kabul:** müşteri seç/oluştur → cihaz seç/oluştur → şikâyet → fiş. Seri okutma destekli, ama seri zorunlu değil.
- **Servisler:** liste (durum sekmeleri, arama), detay (durum değiştir, kalem ekle, tahsilat, teslim, not, fotoğraf, yazdır).
- **Müşteriler, Cihazlar:** liste, kart, servis geçmişi; müşteride KVKK silme talebi (kişisel veriler silinir, servis kayıtları anonim kalır).
- **Tanımlar:** cihaz kategorileri/markaları, durum adları, vergi oranları.
- **Ayarlar:** işletme bilgileri ve logo (fişte), servis numarası biçimi, e-posta, Eklentiler, yedek, güncelleme.
- **Fiş ve takip:** kabul/teslim fişi (QR) ve `/takip/{record}` (imzalı, salt okunur; servis kapandıktan 30 gün sonra geçersiz, `ServiceAppLink`).
- **Başlarken rehberi:** veriden işaretlenir.

### 3.3 Üye alanı (`/app`): üyelik verilen müşteriler

- `/app` yalnız **müşteri üyelerinin** alanıdır (`user_type:member`, `bind_account`). Personel —
  tek kullanıcı da, Ekip'in kullanıcıları da — her zaman `/panel`'dedir.
- Üyelik **müşteri kartından verilir** (`CustomerService::grantAppAccess()`): hesap firmaya/müşteriye
  aittir, kullanıcı adı müşteri adı, davet müşterinin e-postasına (ya da açıkça yazılan adrese) gider.
  Kurumsal müşterinin yetkilileri kullanıcı değildir (eski kural aynen).
- Çekirdekte üyenin ekranları: **Servislerim** (liste + detay), **Cihazlarım**, **Hesabım**. Takip
  sayfasıyla **aynı** `App\Http\Resources\App\*` sözleşmesini kullanır; iç not, teknisyen vb. sızmaz.
- `ServiceAppLink` üyeliği olana `/app` bağlantısını, olmayana imzalı takip bağlantısını verir.
- Modüller üye alanını `app.*` kancalarıyla genişletir (onay yanıtı, ödemeler/ekstre, bakım
  sözleşmeleri, randevu).

### 3.4 Çekirdek kuralları (eski sistemden aynen)

`turaservis-eski/AGENTS.md`'nin şu kuralları yeni çekirdeğin AGENTS.md'sine taşınır:
her yazma iz bırakır (`causer` + `AttributeChanges`, değişmeyen yazılmaz) · log mesajında isim yok
(`:causer` / `:subject`) · telefon E.164 (`NormalizesPhoneNumbers`, `PhoneNumberRule`) · `abort()` yok
(guard exception'ları) · UI izin şeklindedir, rol şeklinde değil · tasarım sözlüğü
`components/panel/ui/` · `FormRow` container query · iki durumlu alan switch · alan sayfası başlık
tekrarlamaz · fiyatlar KDV hariç, satır KDV'yi dondurur · sistem fatura kesmez · takip bağlantısı
taşıyıcı yetkidir, ekran fişin söylediğinden fazlasını söylemez.

## 4. turaservis-eski'den taşınacak genel parçalar

Kod kaynağı değil, ama şu **genel** parçalar sınanmış olduğu için elle uyarlanarak alınır:
`Support/Activity/*` (AttributeChanges, alan etiketleri), `Support/Phone/*`, guard exception'ları,
`ExtensionRegistry`, `IntegrationRegistry` + Entegrasyonlar ekranı, `GettingStartedService`,
`MenuCounts` deseni, `components/panel/ui/*` tasarım sözlüğü, `ServiceTrackingLink` /
`ServiceAppLink`, QR, `PermissionRequirements` (yetki bağımlılıkları).

Alınmayan: eski demo profili. Çekirdek ücretsizdir; firmaya özel
demo istenirse ayrıca yazılır.

Taşınırken düzeltilecekler (eski sistemde bulunan sorunlar):
`tests/bootstrap.php` olay önbelleğini de dışlar (`APP_EVENTS_CACHE`); testler `$seed = true` ile
örnek veri kurmaz (yalnız `CoreDataSeeder`).

## 5. Modül kataloğu

Bağımlılıklar `module.json` `requires` içinde diğer modül anahtarlarıyla yazılır.

### 5.1 Atölye (eski sistemin bugünkü yapısına giden yol)

| Anahtar | Paket | Getirdiği | Bağımlılık |
|---|---|---|---|
| `ekip` | `bsinternet/turaservis-ekip` | Kullanıcılar, Roller/Yetkiler ekranı, rol şablonları (sade/detaylı), teknisyen ataması, "Servislerim", servis kapsamı (`ServiceRecordScope`), "atanmış teknisyen" geçiş koşulu | — |
| `fiyat-listesi` | `bsinternet/turaservis-fiyat-listesi` | Fiyat listesi (kaleme kopyalanır), servis ücreti | — |
| `teklif` | `bsinternet/turaservis-teklif` | Fiyat teklifi + revizyon, müşteri onayı (panelden / takipten e-posta koduyla / telefonla kanıtlı), onay takibi kuyruğu, süre dolumu, onay çıktısı, borcun onaydan doğması | — |
| `garanti` | `bsinternet/turaservis-garanti` | Garanti beyanı + kanıt (append-only), kabulde garanti dondurma, garanti dışı öneri → karar → müşteri rızası, garanti dışı nedenleri | `teklif` |
| `ariza-tespiti` | — | **Çekirdeğe alındı:** tespit kaydı (bulgu, yapılacak iş, iç not; sürümlü), fiş / takip / üye alanı / "hazır" e-postasında görünüm, "tespit girilmeden Hazır yok" ayarı (varsayılan kapalı). "Tespit bekliyor / yapıldı" durakları `teklif` modülünde | — |
| `kabul-hasari` | — | **Çekirdeğe alındı:** tanımlı hasarlar (kategoriye özel), kabulde seçim ve fişe basım, cihazı getiren kişi künyesi; cihaz devri (el değiştirme) de çekirdekte | — |
| `depo` | `bsinternet/turaservis-depo` | Parça kataloğu (marka/kategori), stok hareketi, sayım, giriş belgesi, kritik stok | — |
| `parca-talebi` | `bsinternet/turaservis-parca-talebi` | Talep → verme → teslim alma, kısmi teslim, iade, "parça bekleyen" ekseni, kapatma engeli | `ekip`, `depo` |
| `ic-teslim` | `bsinternet/turaservis-ic-teslim` | Fiziksel sorumlu, birimler arası teslim, kendine teslim, teslim takibi | `ekip` |
| `cihaz-yasam` | `bsinternet/turaservis-cihaz-yasam` | Cihaz yaşam döngüsü (firma malı, iade, imha), cihaz deposu, cihaz değişimi | `depo` |
| `kalite` | `bsinternet/turaservis-kalite` | Kontrol maddeleri (tür/kategori kapsamı), tutanak, kalite durağı | — |
| `kasa` | `bsinternet/turaservis-kasa` | Alınan ödemeler, bekleyen tahsilatlar, faturalanacaklar (işaret) | — |
| `rapor` | `bsinternet/turaservis-rapor` | Ciro/tahsilat raporları, teknisyen performansı, geri dönüş (rework) | (`ekip` varsa teknisyen raporu) |
| `katalog` | `bsinternet/turaservis-katalog` | Cihaz model kataloğu (öneri, kopyalanır), toplu içe aktarma | — |
| `portal` | `bsinternet/turaservis-portal` | Çekirdekteki üye alanını genişletir (Ödemelerim ve cihaz detayı çekirdekte): ekstre, belge/fiş indirme, üyenin servis talebi açması, servis geçmişi raporu | — |
| `mesaj` | `bsinternet/turaservis-mesaj` | Kullanıcılar arası yazışma, rol hiyerarşisi | `ekip` |
| `ozel-alan` | — | **Çekirdeğe alındı:** müşteri / cihaz / servis kaydına özel alanlar (cihaz ve servis alanı kategoriye özel), "müşteriye göster" ile fiş ve takip; modüller kendi varlığını `CustomFieldRegistry` ile ekler (ör. parça) | — |

### 5.2 Yerinde servis

| Anahtar | Getirdiği | Bağımlılık |
|---|---|---|
| `yerinde` | Servis kaydına **yerinde** türü; cihazın kurulu olduğu adres/konum; ziyaret (planlandı → yola çıktı → vardı → bitti, zaman damgalı); birden çok ziyaret; yerinde fotoğraf + müşteri imzası; mobil öncelikli "Bugünkü işlerim" ekranı; takip sayfasında randevu bilgisi | — |
| `takvim` | Randevu planlama, gün/hafta takvimi, ziyaret sürükle-bırak, teknisyen bazlı görünüm (Ekip varsa), çakışma uyarısı | `yerinde` |
| `rota` | Günlük ziyaret sırası, harita bağlantısı (dış harita uygulamasına link; harita API'si sonra) | `yerinde` |

### 5.3 Bakım

| Anahtar | Getirdiği | Bağımlılık |
|---|---|---|
| `bakim` | **Bakım sözleşmesi** (müşteri + kapsanan cihazlar + başlangıç/bitiş + dönem), **bakım planı** (her N gün/ay; cihaz kategorisine göre varsayılan), planın zamanı gelince **iş emrini kendiliğinden açması** (zamanlanmış iş), yaklaşan / geciken bakım kuyruğu, bakım kontrol listesi + tutanak, müşteriye e-posta hatırlatma, sözleşme yenileme uyarısı | — (`yerinde` ile birlikte yerinde bakım) |
| `sla` | Sözleşmeye yanıt/çözüm süresi, gecikme kuyruğu ve uyarısı | `bakim` |
| `periyodik-muayene` | Yasal muayene takibi (ör. asansör yıllık muayenesi, etiket rengi, sonraki tarih) — bakımdan ayrı bir tarih ekseni | `bakim` |

### 5.4 Sektör şablonları (veri modülleri)

Kod içermeyen, `database.seed` ile kategori, kontrol maddesi, bakım periyodu ve örnek durum adı
getiren modüller: `sablon-kombi`, `sablon-klima`, `sablon-asansor`, `sablon-beyaz-esya`,
`sablon-elektronik`. Var olan veriyi ezmez, yalnız ekler (eski demo profili kuralı).

### 5.5 Paket önerisi (fiyatlar sonra)

| Paket | İçerik |
|---|---|
| **Ücretsiz** | Çekirdek (özel alanlar dahil) + `fiyat-listesi`, `katalog`, sektör şablonları |
| **Atölye** | `ekip`, `teklif`, `garanti`, `kasa`, `rapor` |
| **Atölye Pro** | Atölye + `depo`, `parca-talebi`, `ic-teslim`, `cihaz-yasam`, `kalite`, `portal`, `mesaj` (= eski sistemin bugünkü hâli) |
| **Yerinde Servis** | `yerinde`, `takvim`, `rota` |
| **Bakım** | `bakim`, `sla`, `periyodik-muayene` |

## 6. Geliştirme düzeni

- Çekirdek: `Herd/turaservis` (git, GitHub'da açık depo).
- Modüller: `Herd/turaservis-{anahtar}` (her biri ayrı git deposu). Yerelde çekirdeğin `composer.json`'ına path repository
  (`../turaservis-*`) eklenir.
- Her modül kendi testlerini taşır; çekirdek CI'ı modülsüz çalışır ve yeşil kalır.
- `composer ci:check` (Pint + ESLint + Prettier + tsc + Pest) her teslimden önce.

## 7. Yol haritası

**Faz 0 — İskelet**
1. Panel iskeletini kur, adı/markayı Tura Servis yap (`marka/` klasöründeki logo ve ikonlar), lisans + EK-KOSULLAR.
2. Eklenti altyapısını kur (§2.2, Bayi Yazılımı referans): keşif, durum, `turaservis:install/uninstall`, Eklentiler ekranı, vendor sayfa çözümü, slot'lar.
3. Kurulum sihirbazı, `turaservis:update`, `turaservis:backup`, hata bildirimi, CSP.
4. eski sistemden genel parçalar (§4), AGENTS.md'ye çekirdek kuralları.
5. `turaservis-modul-ornegi` (yeni modül şablonu).

**Faz 1 — Ücretsiz çekirdek (v1.0 yayını)**
6. Müşteri, cihaz, tanımlar.
7. Servis kabul → kalem → tahsilat → teslim, durum kaydı + geçiş registry'si.
8. Fiş, QR, takip sayfası, e-posta bildirimleri (kabul, hazır, teslim); müşteriye üyelik verme ve üye alanı (Servislerim, Cihazlarım, Hesabım).
9. Pano, Başlarken, genişletme noktalarının (§2.4) tamamı + her biri için test.
10. Örnek modül ile genişletme noktalarının uçtan uca sınanması.

**Faz 2 — Atölye paketi**
11. `ekip` (tek → çok kullanıcı geçişinin kanıtı); arıza tespiti ve kabul hasarı çekirdekte.
12. `fiyat-listesi`, `teklif`, `garanti`.
13. `kasa`, `rapor`.

**Faz 3 — Atölye Pro (eski sistemle eşitlik)**
14. `depo`, `parca-talebi`, `cihaz-yasam`, `ic-teslim`, `kalite`.
15. `katalog`, `portal`, `mesaj` (özel alanlar çekirdekte).

**Faz 4 — Yerinde servis**
16. `yerinde`, `takvim`, `rota`; `sablon-klima`, `sablon-kombi`, `sablon-beyaz-esya`.

**Faz 5 — Bakım**
17. `bakim`, `sla`, `periyodik-muayene`; `sablon-asansor`.

**Sonra:** market/katalog yayını, e-fatura / muhasebe entegrasyonları, harita API'si.

## 8. Açık sorular

Şu an yok. (v2'de kapananlar: ekran terimi, market, marka, eski kurulumlar, üye alanı — §1.)
