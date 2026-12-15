# Tura Servis

Teknik servisler için **ücretsiz ve açık kaynak** servis yönetim yazılımı.
Cihazı kabul edersiniz, arızayı tespit edersiniz, işlemi ve tahsilatı kaydedersiniz,
teslim edersiniz; müşteriniz cihazının durumunu takip sayfasından ya da kendi
hesabından izler.

[turaservis.com](https://turaservis.com) · [Yardım](https://yardim.turaservis.com) ·
[API belgesi](https://api.turaservis.com) · [Eklentiler](https://turaservis.com/eklentiler.html) ·
Geliştiren: BS İnternet Hizmetleri

## Neler yapar

**Servis kaydı**
- Hızlı servis kabulü: müşteri ve cihaz seçilir ya da yeni açılır; seri numarası okutulunca
  kayıt doğrudan açılır. Şikâyet, tanımlı arızalar, tanımlı hasarlar, aksesuarlar, fotoğraf ve
  cihazı getiren kişi girilir. Cihaz el değiştirdiyse kabulde yeni sahibine devredilir.
- Düğmelerle ilerleyen durum akışı: Kabul edildi → İşlemde → Hazır → Teslim edildi; işletmeye
  özel ara durumlar tanımlanabilir.
- Arıza tespiti: bulgu ve yapılacak iş müşteriye gösterilir, iç not gösterilmez; her kayıt yeni
  bir sürümdür.
- İşçilik ve parça kalemleri, KDV, fiyat listesinden seçim; tahsilat ve teslimde kalan borç.
- Teslim öncesi kontrol listesi: Hazır'a geçerken cihazın kategorisine uyan maddeler işaretlenir.
- QR kodlu servis fişi; fiş PDF olarak e-postayla gönderilir.

**Müşteri tarafı**
- Şifreli, arama motorlarına kapalı servis takip sayfası.
- Kabulde, Hazır'da ve teslimde e-posta bildirimi.
- Üyelik verilen müşteri kendi servislerini, cihazlarını ve ödemelerini görür.

**Yönetim paneli**
- **Müşteriler:** bireysel ve kurumsal müşteri, kurumsala birden çok yetkili kişi, müşteri
  servis dökümü (PDF), KVKK kapsamında kişisel verileri silme.
- **Cihazlar:** kategori, marka, cihaz kartı ve servis geçmişi.
- **Raporlar:** dönem özeti, kasa (tahsilatlar) ve alacaklar.
- **Servis Tanımları:** servis ayarları, fiyat listesi, tanımlı arızalar ve hasarlar, teslim
  öncesi kontrol, servis durumları; müşteriye, cihaza (kategoriye özel) ve servis kaydına
  **özel alanlar**.
- Genel arama (Ctrl+K), servis panosu, değişiklik izi, gece veritabanı yedeği (isteğe bağlı
  şifreli zip olarak e-postayla).

**API ve MCP**
- Panelde yapılan her iş REST API ile de yapılır (`/api/v1`).
- MCP sunucusu (`/mcp`): Claude gibi yapay zekâ asistanları aynı işlemleri araç olarak kullanır.
- Anahtarlar **Profil → API Anahtarları**'ndan oluşturulur (yalnız okuma ya da okuma ve yazma,
  süreli ya da süresiz); anahtar, sahibinin izinleriyle çalışır.
- Uç noktalar ve araçlar: [api.turaservis.com](https://api.turaservis.com)

## Eklentiler

Çekirdek ücretsizdir ve tek kişinin çalıştığı bir servisin bütün işini yürütür. Ek özellikler
ayrı paket olarak dağıtılan eklentilerle gelir:

| Eklenti | Ne ekler |
|---|---|
| **Ekip** | Kullanıcılar, görevler ve yetkiler; teknisyen ataması, teknisyen raporu, hakediş |
| **Depo** | Parça kataloğu, depolar, stok hareketi, alış, sayım, serviste parça kullanımı ve talebi |
| **Teklif ve Garanti** | Fiyat teklifi ve müşteri onayı, kabulde garanti beyanı, garanti dışı kararı |
| **Ürün Takibi** | Ürün kataloğu ve garanti süresi, satılan seri kaydı, cihaz değişimi, yedek cihaz |
| **Yerinde Servis ve Bakım** | Adreste servis, ziyaretler, takvim ve rota, bakım sözleşmeleri ve otomatik bakım işi |

Eklentiler birbirini tanır ve birlikte daha iyi çalışır; biri kurulu değilse diğeri kendi başına
çalışır. Kurulu sistemde **Sistem Araçları → Eklentiler** ekranında listelenir, açılıp kapatılır.
Eklenti listesi: [turaservis.com/eklentiler.html](https://turaservis.com/eklentiler.html)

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
