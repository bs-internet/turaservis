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
  çok kullanıcıya hazırdır; ekranları Ekip modülü getirir. (1.0.0–1.0.8'de bu ekranlar
  iskeletten kalma olarak çekirdekteydi; **1.0.9'da Ekip'e taşındı**, kullanıcı kararı 2026-12-09.
  Rota / izin adları aynı kaldı.)
- Çekirdek ekranları yine **izin sorar** (`<Can>`, `useCan`, `holdsPermission`). Tek kullanıcıda hepsi
  açık görünür; Ekip kurulunca rol başına daralır. Rol adına göre dallanma yasaktır.
- Super Admin yalnız teknik/destek hesabıdır (isteğe bağlı, sihirbazda oluşturulmaz).

### 2.4 Çekirdeğin genişletme noktaları

Modüllerin çekirdeğe dokunmadan bağlanacağı yerler baştan tanımlanır:

| Kanca / Registry | Ne için | Kim kullanır |
|---|---|---|
| `{panel,app,web}.routes.register`, `{area}.menu.register`, `{area}.permissions.register` | Rota, menü, yetki | Hepsi |
| **Durum kaydı** (`ServiceStatusRegistry`) | Modül kendi durumunu ekler (ör. `awaiting_approval`), akıştaki yerini (`step`) bildirir | Teklif, Garanti, Depo (parça talebi), Kalite, Yerinde |
| **Geçiş koşulları** (`StatusTransitionRequirements`) | "Bu duruma geçmek için ..." kuralı ekler; ekran engeli sunucudan sorar | Ekip (atanmış teknisyen), Teklif (onay), Depo (parça talebi), Kalite |
| **Kapatma engelleri** (`closingBlocker`) | Açık uç listesi | Garanti, Depo (parça talebi), Teklif |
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
| `price_items` (plan) | **Fiyat listesi (2026-12-08 kararı, çekirdeğe alındı):** parça ve hizmet/işçilik kalemleri, KDV hariç fiyat, KDV oranı. Tek fiyat kaynağı: kalem formunda seçilince ad/fiyat/KDV kaleme kopyalanır; teklif kalemlerin kopyası olduğu için fiyatı buradan dolaylı alır. Depo kuruluysa depo parçası bir fiyat listesi kalemine bağlanır (depo kendi fiyat tutmaz), stok bilgisini ve stoktan düşmeyi ekler. Kabulde alınan genel servis ücreti de buradan (ayar) |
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

**Ekip ilkesi (2026-12-07):** modüller ekiple de ekipsiz de çalışır. Çekirdek veride zaten çok kullanıcıya hazırdır
(`user_id`, `panel.*` yetkileri, her yetkiyi taşıyan Sahip rolü): ekipsiz kurulumda tek
kullanıcı Sahip'tir ve her şeyi yapar; ekip gelince aynı kod, yetkiler rollere dağıtılarak
çalışır. `ekip`e yalnız **doğası gereği çok kullanıcılı** modüller bağlanır (`ic-teslim`,
`mesaj`: tek kişi kendine teslim etmez). Ekipli hâl, ekip modülünü beklemeden testlerde
ikinci kullanıcı + dar yetkili rolle sınanır.

**Eklentiler birbirini tanır (2026-12-09, kullanıcı kararı; Ekip dahil):** eski "modül ekibi /
başka modülü adıyla tanımaz" kuralı kalktı. Bir eklenti, diğeri **açık ve kuruluysa** onu adıyla
tanıyıp birlikte daha iyi çalışır (tekrarı önler, bildirimi doğru kişiye yollar, şablona izin
ekler); diğeri yoksa sessizce kendi hâline düşer. Denetim: paket sınıfı var + provider yüklü
(kapalı eklentinin provider'ı yüklenmez) + o eklentinin `Installed::ready()`; ör.
`Urun\Support\TeklifGaranti`, `TeklifGaranti\Support\Ekip`. Çekirdek ise hâlâ hiçbir modülü
adıyla tanımaz. Bugünkü bağlar: Ekip görev şablonları Depo / Teklif ve Garanti / Ürün Takibi
izinlerini taşır; teklif yanıtı kaydın teknisyenine de gider; Depo parça talepleri kayıt
kapsamına uyar; Ürün Takibi satış bilgisini Teklif ve Garanti'nin fiş bölümüne ekler; demo
Ekip'le teknisyen hesabı açar.

**Hiçbir rol doldurulmak zorunda değil (2026-12-08):** ekip "teknisyen, depocu, kabulcü…"
koltuklarının hepsine birini koymayı şart koşmaz. Rol yalnız bir yetki kümesidir; Sahip her
yetkiyi taşır, boş kalan koltuğun işi Sahip'te kalır. Sahip + 1 teknisyen ile de sistem tam
çalışır. Modüller iş akışını kişi sayısına ya da rol adına değil, **yetkiye** bağlar (ör.
depoda "parçayı kim verir" = `panel.depo.requests.issue` yetkisi olan).

**Parça talebi `depo`nun içinde (2026-12-08 kararı):** ayrı modül değil, ekip'in içinde de
değil. Talep → verme → kullanma / iade zinciri stok hareketidir; ekip'e konsa ekip depoyu
adıyla tanımak zorunda kalırdı. Depo kullanıcı sayısına bakmaz: **parça
verme yetkisi = kaleme stoktan doğrudan düşme yetkisi**. Bu yetkisi olan (Sahip, depocu)
bugünkü gibi doğrudan düşer; olmayan (teknisyen) "Parça iste" ile ister, verilen parçayı kaleme
ekler, kullanmadığını iade eder. Tek kullanıcıda Sahip her yetkiyi taşıdığı için talep hiç
görünmez. Ayardan kapatılabilir.

### 5.1 Atölye (fikir listesi; yapılanlar: `depo`, `teklif-garanti` — bkz. §5.5)

| Anahtar | Paket | Getirdiği | Bağımlılık |
|---|---|---|---|
| `ekip` | `bsinternet/turaservis-ekip` | Kullanıcılar, Roller/Yetkiler ekranı, rol şablonları (sade/detaylı), teknisyen ataması, "Servislerim", servis kapsamı (`ServiceRecordScope`), "atanmış teknisyen" geçiş koşulu | — |
| `fiyat-listesi` | — | **Çekirdeğe alındı (2026-12-08):** fiyat listesi (parça + hizmet; kaleme kopyalanır), kabulde servis ücreti. Tek fiyat kaynağı: `depo` parçası fiyat listesi kalemine bağlanır, kendi satış fiyatı / KDV alanı kalkar (canlıda kurulum yok: depo tablosu doğrudan düzenlenir, taşıma migration'ı gerekmez). Ayrı modül yok; fiyat iki yerde tutulmaz (§3.1) | — |
| `teklif-garanti` | `bsinternet/turaservis-teklif-garanti` | **Tek modül (2026-12-07 kararı).** Fiyat teklifi + revizyon (teklif = kalemlerin dondurulmuş kopyası: gönderilirken parça, işçilik her şey yazılmış olur), müşteri onayı (panelden telefonla kanıtlı / takipten e-posta koduyla / üye alanından), onay takibi, süre dolumu, onay çıktısı, retle servis ücreti; garanti beyanı + kanıt (append-only), kabulde garanti dondurma, garanti dışı öneri → karar → müşteri rızası, garanti dışı nedenleri. Plan: `Herd/turaservis-teklif-garanti/todo/` | — |
| `ariza-tespiti` | — | **Çekirdeğe alındı:** tespit kaydı (bulgu, yapılacak iş, iç not; sürümlü), fiş / takip / üye alanı / "hazır" e-postasında görünüm, "tespit girilmeden Hazır yok" ayarı (varsayılan kapalı). "Tespit bekliyor / yapıldı" durakları `teklif` modülünde | — |
| `kabul-hasari` | — | **Çekirdeğe alındı:** tanımlı hasarlar (kategoriye özel), kabulde seçim ve fişe basım, cihazı getiren kişi künyesi; cihaz devri (el değiştirme) de çekirdekte | — |
| `depo` | `bsinternet/turaservis-depo` | Parça kataloğu (marka/kategori), **çoklu depo** (tek depoda görünmez; transfer, kullanıcının varsayılan / araç deposu), **birim dönüşümü** (koli → adet, makara → metre), stok hareketi, sayım, giriş belgesi, kritik stok **+ serviste parça kullanımı**: kalem formunda parça seçimi (ad/fiyat dolar), kalem eklenince/değişince/silinince ve kayıt iptalinde stok düşer / düzelir / iade edilir. Tek kullanıcıda da tam işe yarar. **Parça talebi** (parça verme yetkisi olmayan için): talep → verme (kısmi) → kullanma / iade, "parça bekliyor" süzgeci, teslim engeli. **İlk modül** (plan: `Herd/turaservis-depo/todo/`) | — |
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

**Az eklenti ilkesi (kullanıcı, 2026-12-08):** eklentiler az ve büyük tutulur, küçük parçalara
dallandırılmaz. Ayrı bir "Atölye Pro" paketi yok. Genel ihtiyaç önce çekirdeğe ya da mevcut bir
eklentinin içine alınır (fiyat listesi çekirdeğe, parça talebi depoya alındığı gibi). §5.1–5.4'teki
diğer anahtarlar fikir listesidir; hedef set aşağıdadır.

| Nerede | İçerik |
|---|---|
| **Çekirdek (ücretsiz)** | Özel alanlar, arıza tespiti, kabul hasarı, fiyat listesi; eklenecek: **Teslim Öncesi Kontrol** (Servis Tanımları; maddeler kategoriye özel olabilir, "Hazır"a geçerken sorulur ve kayda yazılır; madde yoksa sorulmaz), **Raporlar + Kasa** (tahsilat listesi, yönteme göre toplamlar, tahsil edilmemiş borç; ciro, açık servis / ortalama süre, sık arızalar, kategori / marka dağılımı; fatura ve muhasebe yok) |
| **Eklentiler** | `depo` ✅ (parça talebi dahil), `teklif-garanti` ✅, `ekip` ✅ (kullanıcılar, görevler, yetkiler, teknisyen atama, Servislerim, kapsam, görev şablonları, teknisyen raporu, hakediş; gerekirse iç teslim / mesaj içine), **ürün takibi** (sattığı ürüne servis veren işletme: ürün kataloğu + garanti süresi + toplu içe aktarma, satılan seri kaydı, kabulde garantiyi kendiliğinden hesaplama, teklif-garantiye genel kancayla kanıt, cihaz yaşam döngüsü: değişim, yedek cihaz, kullanım dışı, imha; eski `katalog` + `cihaz-yasam`), **Yerinde Servis ve Bakım** (`yerinde`, tek eklenti: eski `yerinde` + `takvim` + `rota` + `bakim`; `sla` / `periyodik-muayene` gerekirse içine; bakım ayardan kapatılabilir, sözleşme yokken bakım menüsü görünmez) |
| **Yok** | `portal` (müşterinin kendi servis talebi açması dahil, kullanıcı: şimdilik gerek yok), `kasa` / `rapor` / `kalite` / `katalog` / `cihaz-yasam` ayrı eklenti olarak (yukarıdakilere katıldı) |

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

**Faz 2 — Eklentiler (`depo`, `teklif-garanti`)**
11. `depo` ilk modül — **1.0.0 bitti (2026-12-07)**, `Herd/turaservis-depo`; şablon `Herd/turaservis-modul-ornegi` (madde 5) ondan çıkarıldı. (2026-12-07 kararı; ekiple / ekipsiz çalışma ilkesinin ve modül yaşam döngüsünün gerçek paketle kanıtı, iskeletinden `turaservis-modul-ornegi` çıkarılır); ardından `ekip` (tek → çok kullanıcı geçişinin kanıtı); arıza tespiti ve kabul hasarı çekirdekte.
12. `teklif-garanti` (tek modül) — **1.0.0 bitti (2026-12-08)**, `Herd/turaservis-teklif-garanti`, Tura Servis 1.0.5 ister; ardından **çekirdekte fiyat listesi** (1.0.6) + `depo` uyarlaması (parça fiyat listesi kalemine bağlanır; canlıda kurulum olmadığı için eklenti tabloları doğrudan düzenlenir).

**Faz 3 — Sıra (kullanıcı onayı, 2026-12-08)**
13. Çekirdek: Teslim Öncesi Kontrol, Raporlar + Kasa.
14. `ekip` — **1.0.0 bitti (2026-12-09)**, `Herd/turaservis-ekip`, Tura Servis 1.0.10 ister.
    Kullanıcılar / Görevler / Yetkiler çekirdekten taşındı (çekirdek 1.0.9 tek kullanıcılı);
    teknisyen ataması, Servislerim, isteğe bağlı kapsam (`ekip.scope.own`), "atanmadan işleme
    alınmasın" ayarı, atama bildirimi, görev şablonları, Raporlar → Teknisyenler.
15. Ürün takibi (`urun`, `bsinternet/turaservis-urun`) — **1.0.0 bitti** (2026-12-09), plan
    `Herd/turaservis-urun/todo/`: Faz 1 (ürün kataloğu + Excel/CSV içe aktarma) ve Faz 2
    (satılan seri kaydı, cihaza bağlama, 0.2.0) ve Faz 3 (kabulde satış garantisi, onarım günleri
    garantiye, `equipment.warranty.evidence` kancası; Teklif ve Garanti 1.1.0) bitti
    (2026-12-09); Faz 4 (cihaz durumu, serviste değişim, yedek cihaz emanet / iade; 0.4.0) bitti;
    Faz 5 (Raporlar → Ürünler, genel arama, örnek veri, kaldır / yeniden kur; 1.0.0) bitti.
16. **Yerinde Servis ve Bakım** (`yerinde`, tek eklenti; kullanıcı kararı 2026-12-08):
    - Yerinde servis: kayıtta yerinde türü, adres / konum, ziyaret (planlandı → yola çıktı →
      vardı → bitti, zaman damgalı), birden çok ziyaret, yerinde fotoğraf + imza, "Bugünkü
      işlerim", randevu takvimi, günlük ziyaret sırası (harita uygulamasına bağlantı), takip
      sayfasında randevu.
    - Bakım: sözleşme (müşteri + kapsanan cihazlar + süre), bakım planı (her N gün / ay;
      kategoriye göre varsayılan), zamanı gelince iş emrinin kendiliğinden açılması, yaklaşan /
      geciken bakım listesi, bakım kontrol listesi, müşteriye e-posta hatırlatma, sözleşme
      yenileme uyarısı. Ayardan kapatılabilir; sözleşme yokken bakım menüsü görünmez.
    - Sitede "Tura Servis Bakım" diye ayrıca tanıtılabilir; satılan aynı eklentidir.
    - Durum: **1.0.0 bitti** (2026-12-10); plan `Herd/turaservis-yerinde/todo/todo.md`.
      Çekirdek 1.0.11: fiş bölümünde gömülü görsel (imza).

Sektör şablonları sonra.

**Sonra:** market/katalog yayını, e-fatura / muhasebe entegrasyonları, harita API'si.

## 8. Açık sorular

Şu an yok.

(2026-12-08 kapanan: **bakım** Tura Servis'in eklentisidir, ayrı yazılım değil — servis
firmasının müşterisine sattığı periyodik bakım; fabrika içi bakım yönetimi (CMMS) kapsam dışı.
Yerinde servisle tek eklenti: **Yerinde Servis ve Bakım**.
v2'de kapananlar: ekran terimi, market, marka, eski kurulumlar, üye alanı — §1.)
