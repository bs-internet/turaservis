# Tura Servis

Teknik servisler için **ücretsiz ve açık kaynak** servis yönetim yazılımı.
Cihazı kabul edersiniz, arızayı tespit edersiniz, işlemi ve tahsilatı kaydedersiniz,
teslim edersiniz; müşteriniz cihazının durumunu takip sayfasından ya da kendi
hesabından izler.

[turaservis.com](https://turaservis.com) · Geliştiren: BS İnternet Hizmetleri

## Neler yapar

**Servis kaydı**
- Hızlı servis kabulü: müşteri ve cihaz seçilir ya da yeni açılır, seri numarası okutulunca
  kayıt doğrudan açılır; şikâyet, tanımlı arızalar, tanımlı hasarlar, aksesuarlar, fotoğraf
  ve cihazı getiren kişi girilir
- Cihaz el değiştirdiyse kabulde yeni sahibe devir; devir kayda geçer
- Düğmelerle ilerleyen durum akışı: Kabul edildi → İşlemde → Hazır → Teslim edildi;
  işletmeye özel ara durumlar
- Sürümlü arıza tespiti: bulgu ve yapılan iş müşteriye gösterilir, iç not gösterilmez
- İşçilik ve parça kalemleri, vergi, tahsilat; teslimde kalan borç sorulur
- QR kodlu servis fişi, PDF olarak e-postayla gönderim

**Müşteri tarafı**
- Şifreli, arama motorlarına kapalı servis takip sayfası
- Durum değişikliklerinde e-posta bildirimi
- Üyelik verilen müşteri kendi servislerini, cihazlarını ve ödemelerini görür

**Yönetim paneli**
- **Müşteriler:** bireysel ve kurumsal müşteri, kurumsala birden çok yetkili kişi,
  müşteri servis dökümü (PDF), KVKK kapsamında kişisel verileri silme
- **Cihazlar:** kategori, marka, cihaz kartı ve servis geçmişi
- **Servis Tanımları:** servis ayarları, tanımlı arızalar, tanımlı hasarlar, servis durumları
  ve müşteriye / cihaza (kategoriye özel) / servis kaydına **özel alanlar**
- **Kullanıcılar:** görev ve yetki yönetimi, iki adımlı doğrulama, etkinlik ve oturum kayıtları
- Genel arama (Ctrl+K), servis panosu, değişiklik izi
- Gece veritabanı yedeği; isteğe bağlı olarak şifreli zip halinde e-postayla

**API ve MCP**
- Panelde yapılan her iş REST API ile de yapılır (`/api/v1`): servis akışı, müşteriler,
  cihazlar, tanımlar, ayarlar, kullanıcılar ve görevler
- MCP sunucusu (`/mcp`): Claude gibi yapay zekâ asistanları aynı işlemleri araç olarak kullanır
- Anahtarlar **Profil → API Anahtarları**'ndan oluşturulur (yalnız okuma ya da okuma ve yazma,
  süreli ya da süresiz). Anahtar, sahibinin görevindeki izinlerle çalışır.
- Ayrıntı ve uç nokta listesi: [docs/api.md](docs/api.md)

## Eklentiler

Çekirdek tamamen ücretsizdir ve tek kişinin çalıştığı bir servisin bütün işini yürütür.
Ekip, teklif, garanti, depo gibi ek özellikler ayrı paket olarak dağıtılan eklentilerle
gelir. Kurulu sistemde **Sistem Araçları → Eklentiler** ekranında kurulu eklentiler
listelenir ve buradan açılıp kapatılır.

Eklenti listesi ve fiyatlar: [market.turaservis.com](https://market.turaservis.com)

## Gereksinimler

- PHP 8.4 ya da üzeri ve Composer
- MySQL 8+ ya da MariaDB 10.6+
- Node.js 22 LTS (en az 20.19) — ön yüzü derlemek için
- Cron (zamanlanmış görevler ve e-posta kuyruğu)

## Kurulum

Önce boş bir veritabanı oluşturun (`utf8mb4`). Kurulumda iki seçenek sunulur:
**Boş yükle** (yalnız temel veriler) ya da **Örnek verileri yükle** (cihaz kategorileri,
markalar, müşteriler, servis kayıtları). İşletme sahibinin hesabını kurulumda siz
belirlersiniz.

### Komut satırından (önerilen)

```bash
git clone https://github.com/bs-internet/turaservis.git
cd turaservis
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan turaservis:setup
```

`turaservis:setup` veritabanı bilgilerini, site adresini ve yönetici hesabını sorar;
`.env` dosyasını yazar, tabloları kurar ve sistemi canlı kipe alır.

### Tarayıcıdan

Bağımlılıkları kurulmuş ve ön yüzü derlenmiş dosyaları (`vendor/` ve `public/build/` dahil)
sunucuya yükleyip site adresini açın. Kurulum sihirbazı (`/kurulum`) gereksinimleri kontrol
eder, veritabanı bilgilerini ve yönetici hesabını alır. Kurulum bitince sihirbaz kapanır.
Dosyaları yükledikten sonra kurulumu bekletmeden tamamlayın.

## Canlı ortam ayarları

**Zamanlanmış görevler.** Günlük veritabanı yedeği ve (varsayılan olarak) kuyruk
zamanlayıcıyla çalışır. Cron'a ekleyin:

```
* * * * * cd /yol/turaservis && php artisan schedule:run >> /dev/null 2>&1
```

**Kuyruk.** E-postalar ve bildirimler kuyrukla gönderilir. Zamanlayıcı kuyruğu her dakika
boşaltır; paylaşımlı hostingde yalnız cron yeter. VPS'te Supervisor gibi bir süreç
yöneticisiyle sürekli bir işleyici çalıştırabilirsiniz (o zaman isterseniz
`TURASERVIS_QUEUE_VIA_SCHEDULER=false`):

```bash
php artisan queue:work --tries=3
```

**Yedek.** `turaservis:backup` her gece 03:30'da veritabanının yedeğini
`storage/app/private/backups` altına alır (sunucuda `mysqldump` gerekir) ve en yeni 14
yedeği tutar (`TURASERVIS_BACKUP_KEEP`). Sunucu kaybına karşı `TURASERVIS_BACKUP_DISK` ile
bir uzak disk (S3, FTP, SFTP) tanımlayın ya da **Genel Ayarlar → Yedekleme** ekranından
yedeğin şifreli zip olarak e-postayla gönderileceği adresleri girin.

**Hata bildirimi.** Canlıda oluşan hatalar günlüğe (`storage/logs`) yazılır ve işletme
sahibine ve Super Admin'lere e-posta + panel bildirimi olarak gider. Başka adreslere göndermek için:

```
TURASERVIS_ERROR_ALERTS_TO=teknik@alanadi.com
```

**E-posta.** Gönderim ayarları `.env` dosyasındaki `MAIL_*` satırlarındadır (SMTP sunucusu,
kullanıcı, şifre, gönderen adresi).

**Proxy / CDN.** Sunucu Cloudflare ya da bir ters proxy arkasındaysa proxy adreslerini
yazın (`cloudflare` Cloudflare aralıklarının tamamıdır; başka proxy varsa virgülle eklenir);
yoksa istek sınırları ve kayıtlardaki IP adresleri yanlış olur:

```
TRUSTED_PROXIES=cloudflare
```

**İçerik güvenlik politikası (CSP).** Sayfalar yalnız sistemin kendi betiklerinin
çalışmasına izin veren bir CSP başlığıyla gelir (`TURASERVIS_CSP=enforce`). Bir sorun
görürseniz `report` kipine alıp ihlalleri `storage/logs` günlüğünde inceleyebilirsiniz.

**API ve MCP.** Varsayılan olarak açıktır. Anahtar başına dakikada 120 istek
yapılabilir (`TURASERVIS_API_RATE_LIMIT`). Hiç kullanılmayacaksa
`TURASERVIS_API_ENABLED=false` ile kapatılır; o zaman `/api/v1` ve `/mcp` 404 döner.

## Güncelleme

Yeni sürümün dosyalarını alın (`git pull` ya da yüklenen paket), ardından:

```bash
composer install --no-dev --optimize-autoloader
php artisan turaservis:update --build
```

`turaservis:update` siteyi bakıma alır, veritabanı yedeği alır, tabloları günceller,
yetkileri tamamlar, eklentilerin kurulum adımlarını çalıştırır ve önbelleği temizler.
Komut satırı olmayan sunucularda panelde çıkan **Güncellemeyi tamamla** düğmesi aynı işi yapar.

## Eklenti kurulumu

```bash
composer require bsinternet/turaservis-<eklenti>
php artisan turaservis:install <eklenti>     # tablolar, yetkiler, yayımlanan dosyalar
npm run build
```

Kaldırırken sıra önemlidir; `turaservis:uninstall` paketi silmeden **önce** çalışır:

```bash
php artisan turaservis:uninstall <eklenti>   # verileri silmek için: --purge-data
composer remove bsinternet/turaservis-<eklenti>
npm run build
```

Ücretli eklentiler için önce eklentinin deposu tanımlanır
(`composer config repositories.<eklenti> vcs <adres>`); adres eklentiyle birlikte verilir.

## Geliştirme

```bash
composer setup                 # bağımlılıklar, .env, anahtar, tablolar, ön yüz
php artisan migrate --seed     # geliştirme verileri — giriş: admin@admin.com / password
composer dev                   # sunucu + kuyruk + Vite
composer ci:check              # lint + biçim + tip kontrolü + testler
```

Laravel 13 · React 19 · TypeScript · Inertia.js v3 · Tailwind CSS v4 · shadcn/ui · Pest 4.
Mimari ve kurallar [AGENTS.md](AGENTS.md), katkı akışı [CONTRIBUTING.md](CONTRIBUTING.md) dosyasındadır.

## Güvenlik açığı bildirimi

Güvenlik açıklarını herkese açık issue olarak yazmayın. GitHub'da bu deponun
**Security → Report a vulnerability** bölümünden gizli olarak bildirin.

## Lisans

[GNU AGPLv3](LICENSE) ve [ek koşullar](EK-KOSULLAR.md) · © 2026 BS İnternet Hizmetleri

- Ücretsiz kullanabilir, kendi sunucunuza kurabilir, değiştirebilir ve değiştirilmiş sürümü
  satabilirsiniz. Değiştirilmiş sürümü dağıtan ya da internet üzerinden hizmet olarak sunan,
  kaynak kodunu da kullanıcılarına vermek zorundadır.
- Giriş ekranındaki ve yönetim panelindeki "Tura Servis altyapısıyla çalışır · © BS İnternet Hizmetleri"
  atfı kaldırılamaz. Değiştirilmiş sürüm "Tura Servis" adıyla ürün olarak sunulamaz.
- Eklenti sistemiyle yazılıp ayrı paket olarak dağıtılan eklentiler AGPL'ye bağlı değildir;
  dilediğiniz lisansla dağıtabilir ve satabilirsiniz.
