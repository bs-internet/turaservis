# Tura Servis API ve MCP

Tura Servis'in panelde yapılan işlerinin tamamı REST API ile de yapılabilir:
servis kabulü, durum akışı, kalem ve tahsilat, teslim, müşteriler, cihazlar,
tanımlar, ayarlar, kullanıcılar ve görevler. Aynı işlemler MCP sunucusu
üzerinden yapay zekâ asistanlarına (Claude vb.) araç olarak açılır.

- REST API: `https://alanadiniz/api/v1`
- MCP sunucusu: `https://alanadiniz/mcp`

## Anahtar

Anahtarlar panelde **Profil → API Anahtarları**'ndan oluşturulur.

- **Yetki**: *Yalnız okuma* (yalnız GET) ya da *Okuma ve yazma*.
- **Geçerlilik**: 30 gün, 90 gün, 1 yıl ya da süresiz.
- Anahtarın düz metni yalnız oluşturulduğu anda bir kez gösterilir. Kaybolursa
  silinip yenisi oluşturulur.
- Anahtar sahibinin görevindeki izinlerle çalışır. Panelde yapamadığınızı
  API ile de yapamazsınız.
- Anahtarı silmek, onunla yapılan istekleri hemen durdurur. Kullanıcı pasife
  alınırsa anahtarları da çalışmaz.
- Oluşturma ve silme, işlem kayıtlarına düşer.

Her istekte anahtar `Authorization` başlığıyla gönderilir:

```bash
curl https://alanadiniz/api/v1/me \
  -H "Authorization: Bearer 1|tura_..." \
  -H "Accept: application/json"
```

## İzinler

API panelle aynı izinleri kullanır. `api.{x}` adlı uç nokta, panelin
`panel.{x}` iznini ister. Örneğin `GET /api/v1/service`
(`api.service.index`) `panel.service.index` iznini ister.

Görevlere verilen izinler API'de ve MCP'de de aynen geçerlidir. Ayrı bir API
yetki listesi yoktur. `me`, `dashboard`, `search` ve `profile` uç noktaları
izin istemez.

Panelde form sayfası olan yerlerde (`create`) API formun seçeneklerini döndürür
(`…/options`). Bu uç noktalar yine `create` iznini ister.

Bilerek yalnız panelde kalanlar:

- sistem güncellemesi
- modül açma / kapama
- yedekleme ayarları
- kendi e-postanızı, parolanızı, oturumlarınızı ve iki adımlı doğrulamayı değiştirmek
- anahtar oluşturmak

## Yanıt biçimi

| Durum | Gövde |
|---|---|
| Tek kayıt / veri | `{ "data": { … } }` |
| Liste | `{ "data": [ … ], "meta": { "current_page", "last_page", "per_page", "total", "from", "to", … } }`; sayfa `?page=2` |
| İşlem | `{ "message": "…", "data": … }`; oluşturmada `201` |
| Hata | `{ "message": "…", "errors": { "alan": ["…"] } }` |

- **Tutarlar** yanıtlarda **kuruş** olarak (tamsayı) döner: `12550` = 125,50 TL.
  Gönderirken TL yazılır: `"unit_price": "125.50"`.
- **Tarihler** ISO 8601 biçimindedir.
- **Kimlikler** UUID'dir. İki istisna var: görev ve izin kimliği `uuid` alanındadır,
  il ve ilçe adreslerinde ülkenin `slug`'ı ile ilin `code`'u kullanılır.

## Hatalar

| Kod | Anlamı |
|---|---|
| 401 | Anahtar yok, yanlış ya da süresi dolmuş |
| 403 | İzin yok, yalnız okuma anahtarıyla yazma denemesi ya da kullanıcı pasif |
| 404 | Kayıt yok ya da kapsamınız dışında |
| 422 | Doğrulama hatası (`errors`) ya da iş kuralı (ör. "Kabul edilmiş kayda kalem girilmez") |
| 429 | İstek sınırı aşıldı (`Retry-After` başlığına bakın) |

İş kuralları paneldekiyle aynıdır. Kalem yalnız işlemdeyken girilir. Tahsilat
yalnız Hazır durumunda ya da teslimden sonra girilir. Teslim yalnız Hazır
durumundan yapılır; kalan borç varsa ya tahsil edilir ya da `unpaid=true` ile
"sonra ödenecek" işaretlenir.

## İstek sınırı

Anahtar başına dakikada 120 istek. Sınır `TURASERVIS_API_RATE_LIMIT` ile
değiştirilir. Bir MCP araç çağrısı iki istek sayılır.

API'yi ve MCP'yi tamamen kapatmak için `.env`'e
`TURASERVIS_API_ENABLED=false` yazın; ikisi de 404 döner.

## Örnek: servis kabulü

```bash
# 1) Kayıtlı müşteri kartı (hesap) kimliği: müşteri listesinde `account_id`
curl "https://alanadiniz/api/v1/members?q=ayşe" -H "Authorization: Bearer …"

# 2) Yeni cihazla kabul
curl -X POST https://alanadiniz/api/v1/service \
  -H "Authorization: Bearer …" -H "Content-Type: application/json" \
  -d '{
    "account_id": "…",
    "equipment": { "equipment_category_id": "…", "model": "X1", "serial_no": "KL-1" },
    "complaint": "Soğutmuyor",
    "accessories": ["Kumanda"]
  }'

# 3) İşleme al, kalem ekle, Hazır'a geçir, teslim et
curl -X POST  …/api/v1/service/{id}/start
curl -X POST  …/api/v1/service/{id}/items   -d '{"type":"part","description":"Gaz","quantity":1,"unit_price":"500","tax_rate":20}'
# fiyat listesinden: gönderilmeyen tür / açıklama / fiyat / KDV listeden gelir
curl -X POST  …/api/v1/service/{id}/items   -d '{"price_item_id":"…","quantity":2}'
curl -X PATCH …/api/v1/service/{id}/status  -d '{"status":"ready"}'
# teslim öncesi kontrol tanımlıysa: transitions[code=ready].checks listesinin tamamı
curl -X PATCH …/api/v1/service/{id}/status  -d '{"status":"ready","checks":["Test çalıştırması yapıldı"],"check_note":"…"}'
curl -X POST  …/api/v1/service/{id}/deliver -d '{"recipient_name":"Ayşe Yılmaz","payment_amount":"600","payment_method":"card"}'
# kargoyla gönderim: firma + takip no zorunlu; müşteriye takip bağlantısı gider
curl -X POST  …/api/v1/service/{id}/deliver -d '{"method":"cargo","carrier_id":"…","tracking_number":"123456789"}'
```

Kabul üç biçimde yapılır:

1. **Kayıtlı cihaz**: `equipment_id` gönderilir; müşteri cihazdan gelir.
2. **Cihaz el değiştirdi**: `equipment_id`, `transfer=true` ve yeni sahip
   (`account_id` ya da `customer {…}`) gönderilir.
3. **Yeni cihaz**: `equipment {…}` ve müşteri (`account_id` ya da `customer {…}`) gönderilir.

Seçenekler (kategoriler, markalar, tanımlı arızalar, özel alanlar) için
`GET /api/v1/service/options` kullanılır. `?serial=` ile seri numarasından
cihaz aranır.

## MCP (yapay zekâ asistanları)

MCP sunucusu API'nin üstündedir. Her araç bir API uç noktasına iç istek yapar;
doğrulama, iş kuralları, izinler ve işlem kayıtları aynıdır.

- Araçlar yalnız izni olan kullanıcıya listelenir.
- Yalnız okuma anahtarına yalnız okuyan araçlar listelenir.
- Dosya yükleyen ya da PDF döndüren dört uç nokta MCP'de yoktur: fotoğraf
  yükleme, fiş PDF'i, döküm PDF'i ve logo yükleme. Fiş ve döküm için
  e-postayla gönderme araçları vardır.

**Claude Code:**

```bash
claude mcp add --transport http tura-servis https://alanadiniz/mcp \
  --header "Authorization: Bearer 1|tura_..."
```

**Claude Desktop ya da başka bir istemci** (`mcpServers` ayarı):

```json
{
  "mcpServers": {
    "tura-servis": {
      "type": "http",
      "url": "https://alanadiniz/mcp",
      "headers": { "Authorization": "Bearer 1|tura_..." }
    }
  }
}
```

Bağlandıktan sonra asistana örneğin şunlar sorulabilir:

- "Teslim bekleyen cihazları listele."
- "SRV-0142'nin durumunu Hazır yap."
- "Ayşe Yılmaz'ın borçlu servislerinin dökümünü e-postayla gönder."

Asistan önce `whoami` ile yetkilerini öğrenir. Geri alınamaz işlemlerden önce
(iptal, KVKK silme, kalıcı silme) sizden onay ister.

## Eklentiler (modüller)

- **API rotaları**: modül, `api.routes.register` kancasında rota ekler. Rotalar
  ara katmanları ve `api.` ad önekini miras alır. Rota adı `api.{x}` ise
  panelin `panel.{x}` izni gerekir.
- **MCP araçları**: modül, `mcp.tools` filtresiyle `App\Mcp\ApiTool` ekler:

```php
hooks()->filter('mcp.tools', fn (array $tools) => [...$tools,
    new ApiTool('list_quotes', 'api.teklif.index', 'Teklifler', 'Servis tekliflerini listeler.', [
        'q' => ToolParam::string('Arama'),
    ]),
]);
```

## Uç noktalar

### Hesap, pano, arama

| Yöntem | Adres | İzin | MCP aracı | Açıklama |
|---|---|---|---|---|
| GET | `/api/v1/me` | — | `whoami` | Ben kimim |
| GET | `/api/v1/dashboard` | — | `get_dashboard` | Pano |
| GET | `/api/v1/reports` | `panel.reports.overview` | `get_report_overview` | Rapor özeti (`period` = today, yesterday, week, month, last_month, year, custom + `from` / `to`) |
| GET | `/api/v1/reports/cash` | `panel.reports.cash` | `get_cash_report` | Kasa: tahsilatlar (`period`, `method`); `meta.totals`, `meta.amount` |
| GET | `/api/v1/reports/receivables` | `panel.reports.receivables` | `list_receivables` | Alacaklar (`state` = delivered, open); `meta.amount` |
| GET | `/api/v1/search` | — | `search` | Genel arama |
| GET | `/api/v1/profile` | — | `get_profile` | Profilim |
| PATCH | `/api/v1/profile` | — | `update_profile` | Profilimi güncelle |
| GET | `/api/v1/profile/notifications` | — | `list_notifications` | Bildirimlerim |
| PATCH | `/api/v1/profile/notifications/{notification}/read` | — | `mark_notification_read` | Bildirimi okundu yap |

### Servis kayıtları

| Yöntem | Adres | İzin | MCP aracı | Açıklama |
|---|---|---|---|---|
| GET | `/api/v1/service` | `panel.service.index` | `list_service_records` | Servis kayıtları |
| GET | `/api/v1/service/options` | `panel.service.create` | `get_service_intake_options` | Servis kabul seçenekleri |
| POST | `/api/v1/service` | `panel.service.store` | `create_service_record` | Servis kabulü |
| GET | `/api/v1/service/{record}` | `panel.service.show` | `get_service_record` | Servis kaydı |
| GET | `/api/v1/service/{record}/history` | `panel.service.history` | `get_service_history` | Servis kaydı geçmişi |
| PATCH | `/api/v1/service/{record}` | `panel.service.update` | `update_service_intake` | Kabul bilgilerini düzelt |
| PATCH | `/api/v1/service/{record}/status` | `panel.service.status` | `change_service_status` | Servis durumunu değiştir |
| POST | `/api/v1/service/{record}/start` | `panel.service.start` | `start_service` | İşleme al |
| POST | `/api/v1/service/{record}/deliver` | `panel.service.deliver` | `deliver_service` | Teslim et (elden ya da `method=cargo` + `carrier_id` + `tracking_number`) |
| POST | `/api/v1/service/{record}/cancel` | `panel.service.cancel` | `cancel_service` | Servisi iptal et |
| POST | `/api/v1/service/{record}/notes` | `panel.service.notes.store` | `add_service_note` | Not ekle |
| POST | `/api/v1/service/{record}/diagnosis` | `panel.service.diagnosis.store` | `save_service_diagnosis` | Arıza tespiti |
| POST | `/api/v1/service/{record}/photos` | `panel.service.photos.store` | — (dosya) | Fotoğraf yükle (multipart `photos[]`) |
| DELETE | `/api/v1/service/{record}/photos/{photo}` | `panel.service.photos.destroy` | `delete_service_photo` | Fotoğrafı sil |
| GET | `/api/v1/service/{record}/receipt/{type}` | `panel.service.receipt` | — (dosya) | Kabul / teslim fişi (PDF) |
| POST | `/api/v1/service/{record}/email` | `panel.service.email` | `email_service_receipt` | Fişi e-postayla gönder |
| POST | `/api/v1/service/{record}/items` | `panel.service.items.store` | `add_service_item` | Kalem ekle |
| PUT | `/api/v1/service/{record}/items/{item}` | `panel.service.items.update` | `update_service_item` | Kalemi güncelle |
| DELETE | `/api/v1/service/{record}/items/{item}` | `panel.service.items.destroy` | `delete_service_item` | Kalemi sil |
| POST | `/api/v1/service/{record}/payments` | `panel.service.payments.store` | `add_service_payment` | Tahsilat ekle |
| DELETE | `/api/v1/service/{record}/payments/{payment}` | `panel.service.payments.destroy` | `delete_service_payment` | Tahsilatı sil |

### Cihazlar ve katalog

| Yöntem | Adres | İzin | MCP aracı | Açıklama |
|---|---|---|---|---|
| GET | `/api/v1/equipment/categories` | `panel.equipment.categories.index` | `list_equipment_categories` | Cihaz kategorileri |
| POST | `/api/v1/equipment/categories` | `panel.equipment.categories.store` | `create_equipment_category` | Kategori ekle |
| PUT | `/api/v1/equipment/categories/{category}` | `panel.equipment.categories.update` | `update_equipment_category` | Kategoriyi güncelle |
| DELETE | `/api/v1/equipment/categories/{category}` | `panel.equipment.categories.destroy` | `delete_equipment_category` | Kategoriyi sil |
| GET | `/api/v1/equipment/brands` | `panel.equipment.brands.index` | `list_equipment_brands` | Markalar |
| POST | `/api/v1/equipment/brands` | `panel.equipment.brands.store` | `create_equipment_brand` | Marka ekle |
| PUT | `/api/v1/equipment/brands/{brand}` | `panel.equipment.brands.update` | `update_equipment_brand` | Markayı güncelle |
| DELETE | `/api/v1/equipment/brands/{brand}` | `panel.equipment.brands.destroy` | `delete_equipment_brand` | Markayı sil |
| GET | `/api/v1/equipment/accessories` | `panel.equipment.accessories.index` | `list_accessories` | Aksesuarlar |
| POST | `/api/v1/equipment/accessories` | `panel.equipment.accessories.store` | `create_accessory` | Aksesuar ekle |
| PUT | `/api/v1/equipment/accessories/{accessory}` | `panel.equipment.accessories.update` | `update_accessory` | Aksesuarı güncelle |
| DELETE | `/api/v1/equipment/accessories/{accessory}` | `panel.equipment.accessories.destroy` | `delete_accessory` | Aksesuarı sil |
| GET | `/api/v1/equipment` | `panel.equipment.index` | `list_equipment` | Cihazlar |
| GET | `/api/v1/equipment/options` | `panel.equipment.create` | `get_equipment_options` | Cihaz formu seçenekleri |
| POST | `/api/v1/equipment` | `panel.equipment.store` | `create_equipment` | Cihaz ekle |
| GET | `/api/v1/equipment/{equipment}` | `panel.equipment.show` | `get_equipment` | Cihaz |
| PUT | `/api/v1/equipment/{equipment}` | `panel.equipment.update` | `update_equipment` | Cihazı güncelle |
| DELETE | `/api/v1/equipment/{equipment}` | `panel.equipment.destroy` | `delete_equipment` | Cihazı sil |

### Müşteriler

| Yöntem | Adres | İzin | MCP aracı | Açıklama |
|---|---|---|---|---|
| GET | `/api/v1/members` | `panel.members.index` | `list_customers` | Müşteriler |
| GET | `/api/v1/members/options` | `panel.members.create` | `get_customer_options` | Müşteri formu seçenekleri |
| POST | `/api/v1/members` | `panel.members.store` | `create_customer` | Müşteri ekle |
| GET | `/api/v1/members/{user}` | `panel.members.show` | `get_customer` | Müşteri kartı |
| PUT | `/api/v1/members/{user}` | `panel.members.update` | `update_customer` | Müşteriyi güncelle |
| PATCH | `/api/v1/members/{user}/status` | `panel.members.status` | `set_customer_status` | Müşteri durumu |
| POST | `/api/v1/members/{user}/access` | `panel.members.access.grant` | `grant_customer_access` | Üyeliği aç |
| DELETE | `/api/v1/members/{user}/access` | `panel.members.access.revoke` | `revoke_customer_access` | Üyeliği kapat |
| POST | `/api/v1/members/{user}/anonymize` | `panel.members.anonymize` | `anonymize_customer` | KVKK: kişisel verileri sil |
| POST | `/api/v1/members/{user}/email/verify` | `panel.members.email.verify` | `verify_customer_email` | E-postayı onayla |
| POST | `/api/v1/members/{user}/email/change` | `panel.members.email.change` | `change_customer_email` | E-posta değiştir |
| POST | `/api/v1/members/{user}/contacts` | `panel.members.contacts.store` | `add_customer_contact` | Yetkili ekle |
| PUT | `/api/v1/members/{user}/contacts/{contact}` | `panel.members.contacts.update` | `update_customer_contact` | Yetkiliyi güncelle |
| DELETE | `/api/v1/members/{user}/contacts/{contact}` | `panel.members.contacts.destroy` | `delete_customer_contact` | Yetkiliyi sil |
| GET | `/api/v1/members/{user}/statement` | `panel.members.statement.download` | — (dosya) | Servis dökümü (PDF) |
| POST | `/api/v1/members/{user}/statement/email` | `panel.members.statement.email` | `email_customer_statement` | Servis dökümünü gönder |

### Sistem Araçları

| Yöntem | Adres | İzin | MCP aracı | Açıklama |
|---|---|---|---|---|
| GET | `/api/v1/tools/activity` | `panel.tools.activity` | `list_activity` | İşlem kayıtları |
| POST | `/api/v1/tools/cache/clear/{type}` | `panel.tools.cache.clear` | `clear_cache` | Önbelleği temizle |

### Tanımlamalar

| Yöntem | Adres | İzin | MCP aracı | Açıklama |
|---|---|---|---|---|
| GET | `/api/v1/tools/definitions/languages` | `panel.tools.definitions.languages.index` | `list_languages` | Dil listesi |
| GET | `/api/v1/tools/definitions/languages/deleted` | `panel.tools.definitions.languages.deleted` | `list_deleted_languages` | Silinmiş: Dil |
| POST | `/api/v1/tools/definitions/languages` | `panel.tools.definitions.languages.store` | `create_language` | Dil ekle |
| PUT | `/api/v1/tools/definitions/languages/{language}` | `panel.tools.definitions.languages.update` | `update_language` | Dil güncelle |
| PATCH | `/api/v1/tools/definitions/languages/{language}/status` | `panel.tools.definitions.languages.status` | `toggle_language_status` | Dil aç / kapa |
| DELETE | `/api/v1/tools/definitions/languages/{language}` | `panel.tools.definitions.languages.destroy` | `delete_language` | Dil sil |
| PATCH | `/api/v1/tools/definitions/languages/deleted/{language}` | `panel.tools.definitions.languages.restore` | `restore_language` | Dil geri al |
| DELETE | `/api/v1/tools/definitions/languages/deleted/{language}` | `panel.tools.definitions.languages.force-delete` | `force_delete_language` | Dil kalıcı sil |
| GET | `/api/v1/tools/definitions/currencies` | `panel.tools.definitions.currencies.index` | `list_currencies` | Para birimi listesi |
| GET | `/api/v1/tools/definitions/currencies/deleted` | `panel.tools.definitions.currencies.deleted` | `list_deleted_currencies` | Silinmiş: Para birimi |
| POST | `/api/v1/tools/definitions/currencies` | `panel.tools.definitions.currencies.store` | `create_currency` | Para birimi ekle |
| PUT | `/api/v1/tools/definitions/currencies/{currency}` | `panel.tools.definitions.currencies.update` | `update_currency` | Para birimi güncelle |
| PATCH | `/api/v1/tools/definitions/currencies/{currency}/status` | `panel.tools.definitions.currencies.status` | `toggle_currency_status` | Para birimi aç / kapa |
| DELETE | `/api/v1/tools/definitions/currencies/{currency}` | `panel.tools.definitions.currencies.destroy` | `delete_currency` | Para birimi sil |
| PATCH | `/api/v1/tools/definitions/currencies/deleted/{currency}` | `panel.tools.definitions.currencies.restore` | `restore_currency` | Para birimi geri al |
| DELETE | `/api/v1/tools/definitions/currencies/deleted/{currency}` | `panel.tools.definitions.currencies.force-delete` | `force_delete_currency` | Para birimi kalıcı sil |
| GET | `/api/v1/tools/definitions/countries` | `panel.tools.definitions.countries.index` | `list_countries` | Ülke listesi |
| GET | `/api/v1/tools/definitions/countries/deleted` | `panel.tools.definitions.countries.deleted` | `list_deleted_countries` | Silinmiş: Ülke |
| POST | `/api/v1/tools/definitions/countries` | `panel.tools.definitions.countries.store` | `create_country` | Ülke ekle |
| PUT | `/api/v1/tools/definitions/countries/{country}` | `panel.tools.definitions.countries.update` | `update_country` | Ülke güncelle |
| PATCH | `/api/v1/tools/definitions/countries/{country}/status` | `panel.tools.definitions.countries.status` | `toggle_country_status` | Ülke aç / kapa |
| DELETE | `/api/v1/tools/definitions/countries/{country}` | `panel.tools.definitions.countries.destroy` | `delete_country` | Ülke sil |
| PATCH | `/api/v1/tools/definitions/countries/deleted/{country}` | `panel.tools.definitions.countries.restore` | `restore_country` | Ülke geri al |
| DELETE | `/api/v1/tools/definitions/countries/deleted/{country}` | `panel.tools.definitions.countries.force-delete` | `force_delete_country` | Ülke kalıcı sil |
| GET | `/api/v1/tools/definitions/taxes` | `panel.tools.definitions.taxes.index` | `list_taxes` | Vergi oranı listesi |
| GET | `/api/v1/tools/definitions/taxes/deleted` | `panel.tools.definitions.taxes.deleted` | `list_deleted_taxes` | Silinmiş: Vergi oranı |
| POST | `/api/v1/tools/definitions/taxes` | `panel.tools.definitions.taxes.store` | `create_tax` | Vergi oranı ekle |
| PUT | `/api/v1/tools/definitions/taxes/{tax}` | `panel.tools.definitions.taxes.update` | `update_tax` | Vergi oranı güncelle |
| PATCH | `/api/v1/tools/definitions/taxes/{tax}/status` | `panel.tools.definitions.taxes.status` | `toggle_tax_status` | Vergi oranı aç / kapa |
| DELETE | `/api/v1/tools/definitions/taxes/{tax}` | `panel.tools.definitions.taxes.destroy` | `delete_tax` | Vergi oranı sil |
| PATCH | `/api/v1/tools/definitions/taxes/deleted/{tax}` | `panel.tools.definitions.taxes.restore` | `restore_tax` | Vergi oranı geri al |
| DELETE | `/api/v1/tools/definitions/taxes/deleted/{tax}` | `panel.tools.definitions.taxes.force-delete` | `force_delete_tax` | Vergi oranı kalıcı sil |
| GET | `/api/v1/tools/definitions/carriers` | `panel.tools.definitions.carriers.index` | `list_carriers` | Kargo firması listesi |
| GET | `/api/v1/tools/definitions/carriers/deleted` | `panel.tools.definitions.carriers.deleted` | `list_deleted_carriers` | Silinmiş: Kargo firması |
| POST | `/api/v1/tools/definitions/carriers` | `panel.tools.definitions.carriers.store` | `create_carrier` | Kargo firması ekle (`tracking_url` içinde `{code}`) |
| PUT | `/api/v1/tools/definitions/carriers/{carrier}` | `panel.tools.definitions.carriers.update` | `update_carrier` | Kargo firması güncelle |
| PATCH | `/api/v1/tools/definitions/carriers/{carrier}/status` | `panel.tools.definitions.carriers.status` | `toggle_carrier_status` | Kargo firması aç / kapa |
| DELETE | `/api/v1/tools/definitions/carriers/{carrier}` | `panel.tools.definitions.carriers.destroy` | `delete_carrier` | Kargo firması sil |
| PATCH | `/api/v1/tools/definitions/carriers/deleted/{carrier}` | `panel.tools.definitions.carriers.restore` | `restore_carrier` | Kargo firması geri al |
| DELETE | `/api/v1/tools/definitions/carriers/deleted/{carrier}` | `panel.tools.definitions.carriers.force-delete` | `force_delete_carrier` | Kargo firması kalıcı sil |
| GET | `/api/v1/tools/definitions/countries/{country}/cities` | `panel.tools.definitions.countries.cities.index` | `list_cities` | İl listesi |
| GET | `/api/v1/tools/definitions/countries/{country}/cities/deleted` | `panel.tools.definitions.countries.cities.deleted` | `list_deleted_cities` | Silinmiş: İl |
| POST | `/api/v1/tools/definitions/countries/{country}/cities` | `panel.tools.definitions.countries.cities.store` | `create_city` | İl ekle |
| PUT | `/api/v1/tools/definitions/countries/{country}/cities/{city}` | `panel.tools.definitions.countries.cities.update` | `update_city` | İl güncelle |
| PATCH | `/api/v1/tools/definitions/countries/{country}/cities/{city}/status` | `panel.tools.definitions.countries.cities.status` | `toggle_city_status` | İl aç / kapa |
| DELETE | `/api/v1/tools/definitions/countries/{country}/cities/{city}` | `panel.tools.definitions.countries.cities.destroy` | `delete_city` | İl sil |
| PATCH | `/api/v1/tools/definitions/countries/{country}/cities/deleted/{city}` | `panel.tools.definitions.countries.cities.restore` | `restore_city` | İl geri al |
| DELETE | `/api/v1/tools/definitions/countries/{country}/cities/deleted/{city}` | `panel.tools.definitions.countries.cities.force-delete` | `force_delete_city` | İl kalıcı sil |
| GET | `/api/v1/tools/definitions/countries/{country}/cities/{city}/districts` | `panel.tools.definitions.countries.cities.districts.index` | `list_districts` | İlçe listesi |
| GET | `/api/v1/tools/definitions/countries/{country}/cities/{city}/districts/deleted` | `panel.tools.definitions.countries.cities.districts.deleted` | `list_deleted_districts` | Silinmiş: İlçe |
| POST | `/api/v1/tools/definitions/countries/{country}/cities/{city}/districts` | `panel.tools.definitions.countries.cities.districts.store` | `create_district` | İlçe ekle |
| PUT | `/api/v1/tools/definitions/countries/{country}/cities/{city}/districts/{district}` | `panel.tools.definitions.countries.cities.districts.update` | `update_district` | İlçe güncelle |
| PATCH | `/api/v1/tools/definitions/countries/{country}/cities/{city}/districts/{district}/status` | `panel.tools.definitions.countries.cities.districts.status` | `toggle_district_status` | İlçe aç / kapa |
| DELETE | `/api/v1/tools/definitions/countries/{country}/cities/{city}/districts/{district}` | `panel.tools.definitions.countries.cities.districts.destroy` | `delete_district` | İlçe sil |
| PATCH | `/api/v1/tools/definitions/countries/{country}/cities/{city}/districts/deleted/{district}` | `panel.tools.definitions.countries.cities.districts.restore` | `restore_district` | İlçe geri al |
| DELETE | `/api/v1/tools/definitions/countries/{country}/cities/{city}/districts/deleted/{district}` | `panel.tools.definitions.countries.cities.districts.force-delete` | `force_delete_district` | İlçe kalıcı sil |

### Servis Tanımları

| Yöntem | Adres | İzin | MCP aracı | Açıklama |
|---|---|---|---|---|
| GET | `/api/v1/settings/service/settings` | `panel.settings.service.settings.edit` | `get_service_settings` | Servis ayarları |
| PUT | `/api/v1/settings/service/settings` | `panel.settings.service.settings.update` | `update_service_settings` | Servis ayarlarını güncelle |
| GET | `/api/v1/settings/service/fields` | `panel.settings.service.fields.index` | `list_custom_fields` | Özel alanlar |
| POST | `/api/v1/settings/service/fields` | `panel.settings.service.fields.store` | `create_custom_field` | Özel alan ekle |
| PUT | `/api/v1/settings/service/fields/{field}` | `panel.settings.service.fields.update` | `update_custom_field` | Özel alanı güncelle |
| DELETE | `/api/v1/settings/service/fields/{field}` | `panel.settings.service.fields.destroy` | `delete_custom_field` | Özel alanı sil |
| GET | `/api/v1/settings/service/faults` | `panel.settings.service.faults.index` | `list_fault_definitions` | Tanımlı arıza listesi |
| POST | `/api/v1/settings/service/faults` | `panel.settings.service.faults.store` | `create_fault_definition` | Tanımlı arıza ekle |
| PUT | `/api/v1/settings/service/faults/{definition}` | `panel.settings.service.faults.update` | `update_fault_definition` | Tanımlı arıza güncelle |
| DELETE | `/api/v1/settings/service/faults/{definition}` | `panel.settings.service.faults.destroy` | `delete_fault_definition` | Tanımlı arıza sil |
| GET | `/api/v1/settings/service/damages` | `panel.settings.service.damages.index` | `list_damage_definitions` | Tanımlı hasar listesi |
| POST | `/api/v1/settings/service/damages` | `panel.settings.service.damages.store` | `create_damage_definition` | Tanımlı hasar ekle |
| PUT | `/api/v1/settings/service/damages/{definition}` | `panel.settings.service.damages.update` | `update_damage_definition` | Tanımlı hasar güncelle |
| DELETE | `/api/v1/settings/service/damages/{definition}` | `panel.settings.service.damages.destroy` | `delete_damage_definition` | Tanımlı hasar sil |
| GET | `/api/v1/settings/service/checks` | `panel.settings.service.checks.index` | `list_check_definitions` | Teslim öncesi kontrol maddeleri |
| POST | `/api/v1/settings/service/checks` | `panel.settings.service.checks.store` | `create_check_definition` | Kontrol maddesi ekle |
| PUT | `/api/v1/settings/service/checks/{definition}` | `panel.settings.service.checks.update` | `update_check_definition` | Kontrol maddesi güncelle |
| DELETE | `/api/v1/settings/service/checks/{definition}` | `panel.settings.service.checks.destroy` | `delete_check_definition` | Kontrol maddesi sil |
| GET | `/api/v1/settings/service/prices` | `panel.settings.service.prices.index` | `list_price_items` | Fiyat listesi (`q`, `type`, `status`; sayfalı) |
| POST | `/api/v1/settings/service/prices` | `panel.settings.service.prices.store` | `create_price_item` | Fiyat listesine ekle |
| PUT | `/api/v1/settings/service/prices/{priceItem}` | `panel.settings.service.prices.update` | `update_price_item` | Fiyatı güncelle |
| DELETE | `/api/v1/settings/service/prices/{priceItem}` | `panel.settings.service.prices.destroy` | `delete_price_item` | Fiyat listesinden sil |
| GET | `/api/v1/settings/service/statuses` | `panel.settings.service.statuses.index` | `list_service_statuses` | Servis durumları |
| POST | `/api/v1/settings/service/statuses` | `panel.settings.service.statuses.store` | `create_service_status` | Ara durum ekle |
| PUT | `/api/v1/settings/service/statuses/{status}` | `panel.settings.service.statuses.update` | `update_service_status` | Durumu güncelle |
| DELETE | `/api/v1/settings/service/statuses/{status}` | `panel.settings.service.statuses.destroy` | `delete_service_status` | Ara durumu sil |

### Genel Ayarlar

| Yöntem | Adres | İzin | MCP aracı | Açıklama |
|---|---|---|---|---|
| GET | `/api/v1/settings/general` | `panel.settings.general.edit` | `get_general_settings` | Genel ayarlar |
| POST | `/api/v1/settings/general` | `panel.settings.general.update` | `update_general_settings` | Genel ayarları güncelle |
| POST | `/api/v1/settings/general/asset` | `panel.settings.general.asset.upload` | — (dosya) | Logo / favicon yükle (multipart `key`, `file`) |
| DELETE | `/api/v1/settings/general/asset` | `panel.settings.general.asset.destroy` | `remove_settings_asset` | Görseli kaldır |
| GET | `/api/v1/settings/general/business` | `panel.settings.general.business.edit` | `get_business_settings` | Kurumsal bilgiler |
| PUT | `/api/v1/settings/general/business` | `panel.settings.general.business.update` | `update_business_settings` | Kurumsal bilgileri güncelle |
| GET | `/api/v1/settings/general/notifications` | `panel.settings.general.notifications.edit` | `get_notification_settings` | Müşteri bildirimleri |
| PUT | `/api/v1/settings/general/notifications` | `panel.settings.general.notifications.update` | `update_notification_settings` | Müşteri bildirimlerini güncelle |
| GET | `/api/v1/settings/general/integrations` | `panel.settings.general.integrations.index` | `list_integrations` | Entegrasyonlar |
| PUT | `/api/v1/settings/general/integrations/{integration}` | `panel.settings.general.integrations.update` | `update_integration` | Entegrasyon ayarları |
| PATCH | `/api/v1/settings/general/integrations/{integration}/status` | `panel.settings.general.integrations.status` | `set_integration_status` | Entegrasyonu aç / kapa |
| POST | `/api/v1/settings/general/integrations/{integration}/test` | `panel.settings.general.integrations.test` | `test_integration` | Entegrasyonu dene |

### Kullanıcılar, görevler, izinler

Kullanıcı, görev ve izin uç noktaları (`/api/v1/settings/users`, `/roles`, `/permissions`) **Ekip** eklentisiyle gelir; çekirdek tek kullanıcılıdır. Liste eklentinin README dosyasında.
