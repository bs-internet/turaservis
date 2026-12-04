<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Mcp\ToolParam as P;

/**
 * Tura Servis MCP araçları. Her araç bir REST API uç noktasıdır (ApiTool);
 * API'deki her işlemin bir aracı vardır. Yalnız dosya alan / dosya döndüren
 * dört uç nokta MCP'de yoktur (bkz. EXCLUDED_ROUTES). Modüller araçlarını
 * `mcp.tools` filtresiyle ekler.
 */
final class ToolCatalog
{
    /** Dosya yükleyen ya da PDF döndüren uç noktalar: MCP'de yerine e-postayla gönderme araçları var. */
    public const EXCLUDED_ROUTES = [
        'api.service.photos.store',
        'api.service.receipt',
        'api.members.statement.download',
        'api.settings.general.asset.upload',
    ];

    /**
     * @return list<ApiTool>
     */
    public function tools(): array
    {
        $tools = [
            ...$this->account(),
            ...$this->service(),
            ...$this->equipment(),
            ...$this->customers(),
            ...$this->systemTools(),
            ...$this->definitions(),
            ...$this->serviceSettings(),
            ...$this->generalSettings(),
            ...$this->team(),
        ];

        /** @var list<ApiTool> $tools */
        $tools = hooks()->apply('mcp.tools', $tools);

        return array_values($tools);
    }

    /**
     * @return list<ApiTool>
     */
    private function account(): array
    {
        return [
            new ApiTool('whoami', 'api.me', 'Ben kimim', 'Bağlı kullanıcıyı, görevlerini, izinlerini ve anahtarın yeteneklerini (read / write) döndürür. Neleri yapabileceğinizi öğrenmek için önce bunu çağırın.'),
            new ApiTool('get_dashboard', 'api.dashboard', 'Pano', 'Servis panosu: açık servis, teslim bekleyen, işleme alınmayı bekleyen sayıları, tahsil edilecek tutar; teslim bekleyen, sırası gelen ve son kabul edilen kayıtlar.'),
            new ApiTool('search', 'api.search', 'Genel arama', 'Servis numarası, müşteri adı, telefon, e-posta, seri no ile her yerde arar. Bir kaydı bulmanın en hızlı yolu.', [
                'q' => P::string('Aranan metin (en az 2 karakter).', true),
            ]),
            new ApiTool('get_profile', 'api.profile.edit', 'Profilim', 'Bağlı kullanıcının profil bilgileri.'),
            new ApiTool('update_profile', 'api.profile.update', 'Profilimi güncelle', 'Bağlı kullanıcının adını değiştirir.', [
                'name' => P::string('Ad soyad.', true),
            ]),
            new ApiTool('list_notifications', 'api.profile.notifications', 'Bildirimlerim', 'Uygulama içi bildirimler, en yenisi önce (sayfa başı 20).', [
                'unread' => P::boolean('true: yalnız okunmamışlar.'),
                'page' => P::integer('Sayfa numarası.'),
            ]),
            new ApiTool('mark_notification_read', 'api.profile.notifications.read', 'Bildirimi okundu yap', 'Bir bildirimi okundu olarak işaretler.'),
        ];
    }

    /**
     * @return list<ApiTool>
     */
    private function service(): array
    {
        $customFields = P::object('Özel alan değerleri: { "alan_kimliği": "değer" }. Alanlar get_service_intake_options içinde.');

        return [
            new ApiTool('list_service_records', 'api.service.index', 'Servis kayıtları', 'Servis kayıtlarını listeler (sayfa başı 25, en yeni kabul önce). meta.statuses durumları ve sayılarını verir. Tutarlar kuruştur (12550 = 125,50 TL).', [
                'status' => P::string('active (varsayılan: kapanmamış hepsi) | all | durum kodu (open, in_progress, ready, delivered, cancelled ya da tanımlı ara durum kodu).'),
                'q' => P::string('Servis no, müşteri, telefon, seri no, marka / model içinde arar.'),
                'page' => P::integer('Sayfa numarası.'),
            ]),
            new ApiTool('get_service_intake_options', 'api.service.create', 'Servis kabul seçenekleri', 'Servis kabulü için seçenekler: kategoriler, markalar, aksesuar önerileri, tanımlı arızalar / hasarlar, özel alanlar, ödeme yöntemleri, kalem türleri, KDV oranları. serial ile cihaz, customer_q ile müşteri arar (kabulden önce cihazın kayıtlı olup olmadığını buradan bakın).', [
                'serial' => P::string('Seri no ile kayıtlı cihaz arar (open_record doluysa cihaz zaten serviste).'),
                'customer_q' => P::string('Müşteri arar (ad, telefon, e-posta).'),
            ]),
            new ApiTool('create_service_record', 'api.service.store', 'Servis kabulü', "Yeni servis kaydı açar (cihaz kabulü). Üç durum:\n1) Kayıtlı cihaz: equipment_id verin (müşteri cihazdan gelir).\n2) Kayıtlı cihaz el değiştirdi: equipment_id + transfer=true + account_id (yeni sahip) ya da customer.\n3) Yeni cihaz: equipment {...} verin; müşteri için account_id (kayıtlı müşteri kartı) ya da customer {...} (yeni müşteri).\nŞikâyet (complaint) ya da tanımlı arıza (faults) gerekir. Fotoğraf MCP ile eklenemez.", [
                'equipment_id' => P::string('Kayıtlı cihazın kimliği.'),
                'transfer' => P::boolean('Kayıtlı cihaz başka müşteriye geçtiyse true; account_id ya da customer ile yeni sahip verilir.'),
                'account_id' => P::string('Kayıtlı müşteri kartının (hesap) kimliği. Müşteri listesindeki `account_id`.'),
                'customer' => P::object('Yeni müşteri: { type: individual|corporate, name, phone, email, legal_name, tax_number (kurumsal 10 hane), contact_name, contact_position, contact_phone, custom_fields }.'),
                'equipment' => P::object('Yeni cihaz: { equipment_category_id, equipment_brand_id, model, serial_no, custom_fields }.'),
                'complaint' => P::string('Müşterinin anlattığı arıza (faults yoksa zorunlu).'),
                'faults' => P::array('Tanımlı arıza adları (get_service_intake_options → faults[].name).'),
                'damages' => P::array('Kabuldeki hasarlar (damages[].name).'),
                'accessories' => P::array('Cihazla gelen aksesuarlar (ör. "Şarj aleti").'),
                'dropoff_name' => P::string('Cihazı müşteri dışında biri getirdiyse adı.'),
                'dropoff_phone' => P::string('Getirenin telefonu.'),
                'dropoff_relation' => P::string('Getirenin yakınlığı (ör. eşi, çalışanı).'),
                'intake_note' => P::string('İç not (müşteriye görünmez).'),
                'custom_fields' => $customFields,
            ]),
            new ApiTool('get_service_record', 'api.service.show', 'Servis kaydı', 'Kaydın tamamı: müşteri, cihaz, şikâyet, kalemler, tahsilatlar, notlar, arıza tespitleri, durum geçmişi, teslim; geçilebilecek durumlar (transitions), engeller (blockers), takip adresi, fotoğraflar, özel alanlar. Tutarlar kuruştur.'),
            new ApiTool('get_service_history', 'api.service.history', 'Servis kaydı geçmişi', 'Kayda yazılan işlemler (kim, ne zaman, ne değişti), en yenisi önce, en çok 100.'),
            new ApiTool('update_service_intake', 'api.service.update', 'Kabul bilgilerini düzelt', 'Kabul bilgilerini düzeltir (şikâyet, arızalar, hasarlar, aksesuarlar, getiren, iç not, özel alanlar). Gönderilmeyen alan boşalır; önce get_service_record ile mevcut değerleri alın.', [
                'complaint' => P::string('Müşterinin anlattığı arıza (faults yoksa zorunlu).'),
                'faults' => P::array('Tanımlı arıza adları.'),
                'damages' => P::array('Hasarlar.'),
                'accessories' => P::array('Aksesuarlar.'),
                'dropoff_name' => P::string('Getirenin adı.'),
                'dropoff_phone' => P::string('Getirenin telefonu.'),
                'dropoff_relation' => P::string('Getirenin yakınlığı.'),
                'intake_note' => P::string('İç not.'),
                'custom_fields' => $customFields,
            ]),
            new ApiTool('change_service_status', 'api.service.status', 'Servis durumunu değiştir', 'Kaydı başka bir duruma geçirir. Yalnız kaydın `transitions` listesindeki durumlara geçilebilir; engel varsa (ör. arıza tespiti yok) 422 ile nedeni döner. Teslim ve iptal için deliver_service / cancel_service kullanın.', [
                'status' => P::string('Hedef durum kodu (transitions[].code).', true),
                'note' => P::string('Durum değişikliği notu.'),
                'extensions' => P::object('Modüllerin istediği ek alanlar (gerekirse).'),
            ]),
            new ApiTool('start_service', 'api.service.start', 'İşleme al', 'Kabul edilmiş kaydı işleme alır (durum: İşlemde).', [
                'note' => P::string('Not.'),
            ]),
            new ApiTool('deliver_service', 'api.service.deliver', 'Teslim et', 'Hazır durumdaki cihazı teslim eder. Kalan borç varsa ya payment_amount + payment_method ile tahsil edin ya da unpaid=true ile "sonra ödenecek" işaretleyin.', [
                'recipient_name' => P::string('Teslim alan kişinin adı.', true),
                'recipient_phone' => P::string('Teslim alanın telefonu.'),
                'recipient_relation' => P::string('Teslim alanın müşteriye yakınlığı.'),
                'note' => P::string('Teslim notu.'),
                'payment_amount' => P::string('Teslimde alınan ödeme, TL (ör. "1250.50").'),
                'payment_method' => P::string('Ödeme yöntemi.', false, ['cash', 'card', 'transfer']),
                'unpaid' => P::boolean('Kalan borç olduğu hâlde teslim (ödeme sonra).'),
            ]),
            new ApiTool('cancel_service', 'api.service.cancel', 'Servisi iptal et', 'Kaydı iptal eder (kapanır).', [
                'text' => P::string('İptal nedeni.', true),
            ], destructive: true),
            new ApiTool('add_service_note', 'api.service.notes.store', 'Not ekle', 'Kayda iç not ekler (müşteriye görünmez).', [
                'text' => P::string('Not.', true),
            ]),
            new ApiTool('save_service_diagnosis', 'api.service.diagnosis.store', 'Arıza tespiti', 'Arıza tespitini yazar; her kayıt yeni sürümdür. finding ve work müşteriye (fiş, takip sayfası, e-posta) görünür, internal_note görünmez. Kayıt işlemdeyken girilir.', [
                'finding' => P::string('Tespit edilen arıza (müşteri görür).', true),
                'work' => P::string('Yapılan / yapılacak işlem (müşteri görür).'),
                'internal_note' => P::string('İç not (müşteri görmez).'),
            ]),
            new ApiTool('delete_service_photo', 'api.service.photos.destroy', 'Fotoğrafı sil', 'Kaydın bir fotoğrafını siler.'),
            new ApiTool('email_service_receipt', 'api.service.email', 'Fişi e-postayla gönder', 'Kabul ya da teslim fişini PDF ekiyle e-postayla gönderir.', [
                'type' => P::string('intake (kabul) | delivery (teslim; yalnız teslim edilmiş kayıtta).', true, ['intake', 'delivery']),
                'email' => P::string('Alıcı e-posta adresi.', true),
            ]),
            new ApiTool('add_service_item', 'api.service.items.store', 'Kalem ekle', 'Kayda parça ya da işçilik kalemi ekler. Yalnız kayıt işlemdeyken (İşlemde / ara durum). Dönen tutarlar kuruştur.', [
                'type' => P::string('part (parça) | labor (işçilik).', true, ['part', 'labor']),
                'description' => P::string('Açıklama.', true),
                'quantity' => P::number('Miktar.', true),
                'unit_price' => P::string('KDV hariç birim fiyat, TL (ör. "450.00").', true),
                'tax_rate' => P::number('KDV oranı (ör. 20).', true),
            ]),
            new ApiTool('update_service_item', 'api.service.items.update', 'Kalemi güncelle', 'Kalemi günceller (tüm alanlar gönderilir).', [
                'type' => P::string('part | labor.', true, ['part', 'labor']),
                'description' => P::string('Açıklama.', true),
                'quantity' => P::number('Miktar.', true),
                'unit_price' => P::string('KDV hariç birim fiyat, TL.', true),
                'tax_rate' => P::number('KDV oranı.', true),
            ]),
            new ApiTool('delete_service_item', 'api.service.items.destroy', 'Kalemi sil', 'Kalemi siler.'),
            new ApiTool('add_service_payment', 'api.service.payments.store', 'Tahsilat ekle', 'Tahsilat kaydeder. Yalnız Hazır ya da teslim edilmiş kayıtta.', [
                'amount' => P::string('Tutar, TL (ör. "1250.50").', true),
                'method' => P::string('Ödeme yöntemi.', true, ['cash', 'card', 'transfer']),
                'note' => P::string('Not.'),
            ]),
            new ApiTool('delete_service_payment', 'api.service.payments.destroy', 'Tahsilatı sil', 'Tahsilatı siler.'),
        ];
    }

    /**
     * @return list<ApiTool>
     */
    private function equipment(): array
    {
        $catalog = fn (): array => [
            'name' => P::string('Ad.', true),
            'status' => P::string('active | passive.', true, ['active', 'passive']),
            'sort_order' => P::integer('Sıra.'),
        ];
        $equipmentFields = [
            'equipment_category_id' => P::string('Kategori kimliği.'),
            'equipment_brand_id' => P::string('Marka kimliği.'),
            'model' => P::string('Model.'),
            'serial_no' => P::string('Seri no (benzersiz).'),
            'notes' => P::string('Not.'),
            'custom_fields' => P::object('Özel alanlar: { "alan_kimliği": "değer" }.'),
        ];

        return [
            new ApiTool('list_equipment', 'api.equipment.index', 'Cihazlar', 'Cihazları listeler.', [
                'q' => P::string('Seri no, model, marka, müşteri içinde arar.'),
                'category' => P::string('Kategori kimliği.'),
                'brand' => P::string('Marka kimliği.'),
                'page' => P::integer('Sayfa numarası.'),
            ]),
            new ApiTool('get_equipment_options', 'api.equipment.create', 'Cihaz formu seçenekleri', 'Kategoriler, markalar ve cihaz özel alanları.'),
            new ApiTool('create_equipment', 'api.equipment.store', 'Cihaz ekle', 'Müşteriye cihaz ekler.', [
                'account_id' => P::string('Müşteri kartının (hesap) kimliği.', true),
                ...$equipmentFields,
            ]),
            new ApiTool('get_equipment', 'api.equipment.show', 'Cihaz', 'Cihaz kartı: sahibi, kategori, marka, özel alanlar ve servis geçmişi.'),
            new ApiTool('update_equipment', 'api.equipment.update', 'Cihazı güncelle', 'Cihazı günceller. Sahibi buradan değişmez (servis kabulünde devirle değişir).', $equipmentFields),
            new ApiTool('delete_equipment', 'api.equipment.destroy', 'Cihazı sil', 'Cihazı siler (servis geçmişi olan cihaz silinemez).'),

            new ApiTool('list_equipment_categories', 'api.equipment.categories.index', 'Cihaz kategorileri', 'Kategoriler; üst kategoriler ve altında children.'),
            new ApiTool('create_equipment_category', 'api.equipment.categories.store', 'Kategori ekle', 'Kategori ekler (en çok iki seviye).', [
                'parent_id' => P::string('Üst kategori kimliği (boş: üst kategori).'),
                ...$catalog(),
            ]),
            new ApiTool('update_equipment_category', 'api.equipment.categories.update', 'Kategoriyi güncelle', 'Kategoriyi günceller.', [
                'parent_id' => P::string('Üst kategori kimliği.'),
                ...$catalog(),
            ]),
            new ApiTool('delete_equipment_category', 'api.equipment.categories.destroy', 'Kategoriyi sil', 'Kategoriyi siler.'),
            new ApiTool('list_equipment_brands', 'api.equipment.brands.index', 'Markalar', 'Markalar ve cihaz sayıları.'),
            new ApiTool('create_equipment_brand', 'api.equipment.brands.store', 'Marka ekle', 'Marka ekler.', $catalog()),
            new ApiTool('update_equipment_brand', 'api.equipment.brands.update', 'Markayı güncelle', 'Markayı günceller.', $catalog()),
            new ApiTool('delete_equipment_brand', 'api.equipment.brands.destroy', 'Markayı sil', 'Markayı siler.'),
            new ApiTool('list_accessories', 'api.equipment.accessories.index', 'Aksesuarlar', 'Tanımlı aksesuarlar.'),
            new ApiTool('create_accessory', 'api.equipment.accessories.store', 'Aksesuar ekle', 'Aksesuar ekler.', $catalog()),
            new ApiTool('update_accessory', 'api.equipment.accessories.update', 'Aksesuarı güncelle', 'Aksesuarı günceller.', $catalog()),
            new ApiTool('delete_accessory', 'api.equipment.accessories.destroy', 'Aksesuarı sil', 'Aksesuarı siler.'),
        ];
    }

    /**
     * @return list<ApiTool>
     */
    private function customers(): array
    {
        $user = P::string('Müşterinin kimliği (müşteri listesindeki `id`; müşteri kartı `account_id` değil).', true);
        $fields = [
            'type' => P::string('individual (bireysel) | corporate (kurumsal).', true, ['individual', 'corporate']),
            'name' => P::string('Ad soyad ya da firma adı.', true),
            'phone' => P::string('Telefon.'),
            'email' => P::string('E-posta (app_access için zorunlu).'),
            'tax_number' => P::string('TCKN (bireysel, 11 hane) ya da VKN (kurumsal, 10 hane).'),
            'legal_name' => P::string('Resmî unvan (kurumsal).'),
            'tax_office' => P::string('Vergi dairesi.'),
            'city_id' => P::string('İl kimliği.'),
            'district_id' => P::string('İlçe kimliği.'),
            'address' => P::string('Adres.'),
            'postal_code' => P::string('Posta kodu (5 hane).'),
            'notes' => P::string('Not.'),
            'contacts' => P::array('Kurumsal müşterinin yetkilileri: [{ name, position, email, phone }].', false, 'object'),
            'custom_fields' => P::object('Özel alanlar: { "alan_kimliği": "değer" }.'),
        ];
        $contact = [
            'user' => $user,
            'name' => P::string('Ad soyad.', true),
            'position' => P::string('Görevi.'),
            'email' => P::string('E-posta.'),
            'phone' => P::string('Telefon.'),
        ];

        return [
            new ApiTool('list_customers', 'api.members.index', 'Müşteriler', 'Müşterileri listeler. Her müşterinin `id`si müşteri araçlarında, `account_id` değeri (müşteri kartı) servis kabulü ve cihaz eklemede kullanılır.', [
                'q' => P::string('Ad, telefon, e-posta, vergi no, yetkili içinde arar.'),
                'type' => P::string('individual | corporate.', false, ['individual', 'corporate']),
                'access' => P::string('"1": yalnız üyeliği (müşteri girişi) açık olanlar.'),
                'page' => P::integer('Sayfa numarası.'),
            ]),
            new ApiTool('get_customer_options', 'api.members.create', 'Müşteri formu seçenekleri', 'Müşteri türleri, iller, (city_id verilirse) ilçeler ve müşteri özel alanları.', [
                'city_id' => P::string('İlçeleri istenen il.'),
            ]),
            new ApiTool('create_customer', 'api.members.store', 'Müşteri ekle', 'Müşteri ekler. app_access=true ise üyelik açılır ve davet e-postası gider.', [
                ...$fields,
                'app_access' => P::boolean('Müşteri girişini (üyelik) aç ve davet gönder.'),
            ]),
            new ApiTool('get_customer', 'api.members.show', 'Müşteri kartı', 'Müşteri kartı: bilgiler, yetkililer, cihazlar, son 50 servis, özel alanlar, işlem geçmişi.', ['user' => $user]),
            new ApiTool('update_customer', 'api.members.update', 'Müşteriyi güncelle', 'Müşteri bilgilerini günceller (gönderilmeyen alan boşalır; önce get_customer).', ['user' => $user, ...$fields]),
            new ApiTool('set_customer_status', 'api.members.status', 'Müşteri durumu', 'Müşteriyi aktif / pasif yapar.', [
                'user' => $user,
                'status' => P::string('active | passive.', true, ['active', 'passive']),
            ]),
            new ApiTool('grant_customer_access', 'api.members.access.grant', 'Üyeliği aç', 'Müşterinin girişini açar; parola belirleme daveti e-postayla gider.', ['user' => $user]),
            new ApiTool('revoke_customer_access', 'api.members.access.revoke', 'Üyeliği kapat', 'Müşterinin girişini kapatır; kayıtlar durur.', ['user' => $user]),
            new ApiTool('anonymize_customer', 'api.members.anonymize', 'KVKK: kişisel verileri sil', 'Müşterinin kişisel verilerini kalıcı olarak siler; servis kayıtları anonim kalır. GERİ ALINAMAZ; yalnız müşteri açıkça isterse.', ['user' => $user], destructive: true),
            new ApiTool('verify_customer_email', 'api.members.email.verify', 'E-postayı onayla', 'Müşterinin e-posta adresini onaylanmış işaretler.', ['user' => $user]),
            new ApiTool('change_customer_email', 'api.members.email.change', 'E-posta değiştir', 'Yeni adrese onay bağlantısı gönderir; onaylanınca değişir.', [
                'user' => $user,
                'email' => P::string('Yeni e-posta.', true),
            ]),
            new ApiTool('add_customer_contact', 'api.members.contacts.store', 'Yetkili ekle', 'Kurumsal müşteriye yetkili kişi ekler.', $contact),
            new ApiTool('update_customer_contact', 'api.members.contacts.update', 'Yetkiliyi güncelle', 'Yetkili kişiyi günceller.', $contact),
            new ApiTool('delete_customer_contact', 'api.members.contacts.destroy', 'Yetkiliyi sil', 'Yetkili kişiyi siler.', ['user' => $user]),
            new ApiTool('email_customer_statement', 'api.members.statement.email', 'Servis dökümünü gönder', 'Müşterinin servis dökümünü (PDF) e-postayla gönderir.', [
                'user' => $user,
                'email' => P::string('Alıcı e-posta.', true),
                'scope' => P::string('all (hepsi) | paid (ödenmiş) | unpaid (borçlu) | range (tarih aralığı) | selected (seçili).', true, ['all', 'paid', 'unpaid', 'range', 'selected']),
                'from' => P::string('Başlangıç tarihi YYYY-AA-GG (range).'),
                'to' => P::string('Bitiş tarihi YYYY-AA-GG (range).'),
                'records' => P::array('Servis kaydı kimlikleri (selected).'),
            ]),
        ];
    }

    /**
     * @return list<ApiTool>
     */
    private function systemTools(): array
    {
        return [
            new ApiTool('list_activity', 'api.tools.activity', 'İşlem kayıtları', 'Sistemdeki işlem kayıtları (kim, ne zaman, ne yaptı).', [
                'user_id' => P::string('İşlemi yapan kullanıcı kimliği.'),
                'subject_type' => P::string('Kayıt türü (meta.subject_types).'),
                'causer_type' => P::string('admin (yönetici) | member (müşteri).', false, ['admin', 'member']),
                'from' => P::string('Başlangıç tarihi YYYY-AA-GG.'),
                'to' => P::string('Bitiş tarihi YYYY-AA-GG.'),
                'page' => P::integer('Sayfa numarası.'),
            ]),
            new ApiTool('clear_cache', 'api.tools.cache.clear', 'Önbelleği temizle', 'Önbelleği temizler.', [
                'type' => P::string('Önbellek türü.', true, ['application', 'config', 'route', 'view', 'event', 'compiled', 'all']),
            ]),
        ];
    }

    /**
     * Tanımlamalar: diller, para birimleri, ülkeler, vergi oranları, iller, ilçeler.
     *
     * @return list<ApiTool>
     */
    private function definitions(): array
    {
        $status = P::string('active | passive (yeni kayıt varsayılan pasif).', false, ['active', 'passive']);
        $sort = P::integer('Sıra.');
        $country = P::string('Ülkenin slug\'ı (ör. turkiye; ülke listesindeki `slug`).', true);
        $cityCode = P::string('İlin kodu (ör. 34; il listesindeki `code`).', true);

        $types = [
            // [tekil araç adı, çoğul araç adı, rota öneki, Türkçe ad, alanlar, yol parametresi ezmeleri (güncelle/sil), (geri al / kalıcı sil)]
            ['language', 'languages', 'languages', 'Dil', [
                'code' => P::string('Dil kodu (ör. tr).', true),
                'name' => P::string('Ad.', true),
                'native_name' => P::string('Kendi dilindeki adı.', true),
                'status' => $status, 'sort_order' => $sort,
            ], [], []],
            ['currency', 'currencies', 'currencies', 'Para birimi', [
                'code' => P::string('Kod (ör. TRY).', true),
                'name' => P::string('Ad.', true),
                'symbol' => P::string('Sembol (ör. ₺).', true),
                'decimal_places' => P::integer('Ondalık hane.', true),
                'thousands_separator' => P::string('Binlik ayıracı (tek karakter).', true),
                'decimal_separator' => P::string('Ondalık ayıracı (tek karakter).', true),
                'status' => $status, 'sort_order' => $sort,
            ], [], []],
            ['country', 'countries', 'countries', 'Ülke', [
                'code' => P::string('ISO kodu (ör. TR).', true),
                'name' => P::string('Ad.', true),
                'slug' => P::string('Adres adı (ör. turkiye).'),
                'status' => $status, 'sort_order' => $sort,
            ], [], []],
            ['tax', 'taxes', 'taxes', 'Vergi oranı', [
                'name' => P::string('Ad (ör. KDV %20).', true),
                'rate' => P::number('Oran (ör. 20).', true),
                'status' => $status, 'sort_order' => $sort,
            ], [], []],
            ['city', 'cities', 'countries.cities', 'İl', [
                'country' => $country,
                'country_id' => P::string('Ülkenin kimliği (UUID).', true),
                'code' => P::string('İl kodu (ör. 34).', true),
                'name' => P::string('Ad.', true),
                'status' => $status, 'sort_order' => $sort,
            ], ['country' => $country, 'city' => $cityCode], ['country' => $country, 'city' => P::string('İlin kimliği (UUID).', true)]],
            ['district', 'districts', 'countries.cities.districts', 'İlçe', [
                'country' => $country,
                'city' => $cityCode,
                'city_id' => P::string('İlin kimliği (UUID).', true),
                'name' => P::string('Ad.', true),
                'status' => $status, 'sort_order' => $sort,
            ], ['country' => $country, 'city' => $cityCode], ['country' => $country, 'city' => $cityCode]],
        ];

        $tools = [];

        foreach ($types as [$one, $many, $route, $label, $fields, $pathOverrides, $trashedOverrides]) {
            $parents = array_intersect_key($fields, array_flip(['country', 'city']));
            $route = "api.tools.definitions.{$route}";

            $tools[] = new ApiTool("list_{$many}", "{$route}.index", "{$label} listesi", "Tanımlamalar → {$label}: kayıtlar.", [...$parents, 'page' => P::integer('Sayfa numarası.')]);
            $tools[] = new ApiTool("list_deleted_{$many}", "{$route}.deleted", "Silinmiş: {$label}", "Silinmiş (geri alınabilir) {$label} kayıtları.", [...$parents, 'page' => P::integer('Sayfa numarası.')]);
            $tools[] = new ApiTool("create_{$one}", "{$route}.store", "{$label} ekle", "{$label} ekler.", $fields);
            $tools[] = new ApiTool("update_{$one}", "{$route}.update", "{$label} güncelle", "{$label} günceller.", [...$fields, ...$pathOverrides]);
            $tools[] = new ApiTool("toggle_{$one}_status", "{$route}.status", "{$label} aç / kapa", 'Aktifse pasifleştirir, pasifse aktifleştirir. Varsayılan seçili kayıt pasifleştirilemez.', $pathOverrides);
            $tools[] = new ApiTool("delete_{$one}", "{$route}.destroy", "{$label} sil", "{$label} siler (geri alınabilir).", $pathOverrides);
            $tools[] = new ApiTool("restore_{$one}", "{$route}.restore", "{$label} geri al", "Silinmiş {$label} kaydını geri alır.", $trashedOverrides);
            $tools[] = new ApiTool("force_delete_{$one}", "{$route}.force-delete", "{$label} kalıcı sil", "Silinmiş {$label} kaydını kalıcı olarak siler (geri alınamaz).", $trashedOverrides, destructive: true);
        }

        return $tools;
    }

    /**
     * Servis Tanımları.
     *
     * @return list<ApiTool>
     */
    private function serviceSettings(): array
    {
        $field = [
            'label' => P::string('Alan adı.', true),
            'type' => P::string('Alan tipi.', true, ['text', 'textarea', 'number', 'date', 'select', 'boolean']),
            'options' => P::array('Seçim listesi seçenekleri (type=select).'),
            'required' => P::boolean('Zorunlu mu.'),
            'equipment_category_id' => P::string('Yalnız bu kategori (ve alt kategorileri) için.'),
            'show_to_customer' => P::boolean('Fişte / takip sayfasında müşteriye görünsün.'),
            'status' => P::string('active | passive.', true, ['active', 'passive']),
            'sort_order' => P::integer('Sıra.'),
        ];
        $fault = [
            'name' => P::string('Ad.', true),
            'equipment_category_id' => P::string('Yalnız bu kategori için (boş: her cihaz).'),
            'status' => P::string('active | passive.', true, ['active', 'passive']),
            'sort_order' => P::integer('Sıra.'),
        ];
        $status = [
            'name' => P::string('Durum adı.', true),
            'color' => P::string('Renk.', true, ['slate', 'sky', 'blue', 'violet', 'amber', 'orange', 'emerald', 'teal', 'rose']),
        ];

        $tools = [
            new ApiTool('get_service_settings', 'api.settings.service.settings.edit', 'Servis ayarları', 'Servis numarası biçimi ve arıza tespiti zorunluluğu.'),
            new ApiTool('update_service_settings', 'api.settings.service.settings.update', 'Servis ayarlarını güncelle', 'Servis ayarlarını günceller.', [
                'service_number_prefix' => P::string('Servis no öneki (A-Z, 0-9; en çok 6).'),
                'service_number_year' => P::string('"1": numarada yıl olsun, "0": olmasın.', false, ['0', '1']),
                'service_number_digits' => P::integer('Sıra hanesi (4-8).'),
                'require_diagnosis' => P::string('"1": tespitsiz kayıt Hazır\'a geçmez.', false, ['0', '1']),
            ]),
            new ApiTool('list_custom_fields', 'api.settings.service.fields.index', 'Özel alanlar', 'Müşteri, cihaz ve servis kaydı için tanımlı özel alanlar.'),
            new ApiTool('create_custom_field', 'api.settings.service.fields.store', 'Özel alan ekle', 'Özel alan ekler.', [
                'entity' => P::string('Alanın ait olduğu kayıt (customer | equipment | service ya da modül türü; meta.entities).', true),
                ...$field,
            ]),
            new ApiTool('update_custom_field', 'api.settings.service.fields.update', 'Özel alanı güncelle', 'Özel alanı günceller.', $field),
            new ApiTool('delete_custom_field', 'api.settings.service.fields.destroy', 'Özel alanı sil', 'Özel alanı siler.'),
            new ApiTool('list_service_statuses', 'api.settings.service.statuses.index', 'Servis durumları', 'Servis durumları (çekirdek, modül ve ara durumlar).'),
            new ApiTool('create_service_status', 'api.settings.service.statuses.store', 'Ara durum ekle', 'İşlemde ile Hazır arasına ara durum ekler (ör. Parça bekleniyor).', $status),
            new ApiTool('update_service_status', 'api.settings.service.statuses.update', 'Durumu güncelle', 'Durumun adını / rengini değiştirir.', $status),
            new ApiTool('delete_service_status', 'api.settings.service.statuses.destroy', 'Ara durumu sil', 'Hiç kullanılmamış ara durumu siler.'),
        ];

        foreach (['faults' => ['fault', 'Tanımlı arıza'], 'damages' => ['damage', 'Tanımlı hasar']] as $many => [$one, $label]) {
            $tools[] = new ApiTool("list_{$one}_definitions", "api.settings.service.{$many}.index", "{$label} listesi", "{$label} listesi (kabulde seçilir).");
            $tools[] = new ApiTool("create_{$one}_definition", "api.settings.service.{$many}.store", "{$label} ekle", "{$label} ekler.", $fault);
            $tools[] = new ApiTool("update_{$one}_definition", "api.settings.service.{$many}.update", "{$label} güncelle", "{$label} günceller.", $fault);
            $tools[] = new ApiTool("delete_{$one}_definition", "api.settings.service.{$many}.destroy", "{$label} sil", "{$label} siler.");
        }

        return $tools;
    }

    /**
     * Genel Ayarlar.
     *
     * @return list<ApiTool>
     */
    private function generalSettings(): array
    {
        return [
            new ApiTool('get_general_settings', 'api.settings.general.edit', 'Genel ayarlar', 'Uygulama adı, slogan, logo adresleri ve varsayılanlar (ülke, para birimi, vergi, dil, saat dilimi).'),
            new ApiTool('update_general_settings', 'api.settings.general.update', 'Genel ayarları güncelle', 'Genel ayarları günceller (logo MCP ile yüklenemez).', [
                'app_name' => P::string('Uygulama adı.'),
                'app_slogan' => P::string('Slogan.'),
                'default_country_id' => P::string('Varsayılan ülke kimliği.'),
                'default_currency_id' => P::string('Varsayılan para birimi kimliği.'),
                'default_tax_id' => P::string('Varsayılan vergi oranı kimliği.'),
                'default_language_code' => P::string('Varsayılan dil kodu.'),
                'default_timezone' => P::string('Saat dilimi (ör. Europe/Istanbul).'),
            ]),
            new ApiTool('remove_settings_asset', 'api.settings.general.asset.destroy', 'Görseli kaldır', 'Yüklenmiş logo / koyu logo / favicon\'u kaldırır.', [
                'key' => P::string('Görsel.', true, ['logo_path', 'logo_dark_path', 'favicon_path']),
            ]),
            new ApiTool('get_business_settings', 'api.settings.general.business.edit', 'Kurumsal bilgiler', 'Firma adı, unvan, telefon, e-posta, adres, vergi bilgileri, fiş koşulları.'),
            new ApiTool('update_business_settings', 'api.settings.general.business.update', 'Kurumsal bilgileri güncelle', 'Kurumsal bilgileri günceller (gönderilmeyen alan boşalır).', [
                'business_name' => P::string('Firma adı.'),
                'business_title' => P::string('Resmî unvan.'),
                'business_phone' => P::string('Telefon.'),
                'business_email' => P::string('E-posta.'),
                'business_website' => P::string('Web sitesi.'),
                'business_address' => P::string('Adres.'),
                'business_city_id' => P::string('İl kimliği.'),
                'business_district_id' => P::string('İlçe kimliği.'),
                'business_postal_code' => P::string('Posta kodu.'),
                'business_tax_office' => P::string('Vergi dairesi.'),
                'business_tax_number' => P::string('Vergi no.'),
                'receipt_terms' => P::string('Fişin altındaki koşullar metni.'),
            ]),
            new ApiTool('get_notification_settings', 'api.settings.general.notifications.edit', 'Müşteri bildirimleri', 'Müşteriye giden e-postalar: servise alındı, hazır, teslim edildi ("0" kapalı).'),
            new ApiTool('update_notification_settings', 'api.settings.general.notifications.update', 'Müşteri bildirimlerini güncelle', 'Müşteri e-postalarını açar / kapatır.', [
                'notify_service_received' => P::string('"1" açık, "0" kapalı.', true, ['0', '1']),
                'notify_service_ready' => P::string('"1" açık, "0" kapalı.', true, ['0', '1']),
                'notify_service_delivered' => P::string('"1" açık, "0" kapalı.', true, ['0', '1']),
            ]),
            new ApiTool('list_integrations', 'api.settings.general.integrations.index', 'Entegrasyonlar', 'Kurulu entegrasyonlar, alanları ve durumları (gizli değerler dönmez).'),
            new ApiTool('update_integration', 'api.settings.general.integrations.update', 'Entegrasyon ayarları', 'Entegrasyonun ayarlarını kaydeder.', [
                'config' => P::object('Alan değerleri: { "alan": "değer" } (alanlar list_integrations içinde).', true),
            ]),
            new ApiTool('set_integration_status', 'api.settings.general.integrations.status', 'Entegrasyonu aç / kapa', 'Entegrasyonu açar ya da kapatır.', [
                'active' => P::boolean('true: aç, false: kapat.', true),
            ]),
            new ApiTool('test_integration', 'api.settings.general.integrations.test', 'Entegrasyonu dene', 'Bağlantıyı dener; başarısızsa hata mesajı döner.'),
        ];
    }

    /**
     * Kullanıcılar, görevler, izinler.
     *
     * @return list<ApiTool>
     */
    private function team(): array
    {
        $user = P::string('Panel kullanıcısının kimliği (UUID).', true);
        $permissions = P::array('İzin adları (tam liste; ör. panel.service.index). Seçenekler get_role_options içinde.');

        return [
            new ApiTool('list_users', 'api.settings.users.index', 'Kullanıcılar', 'Panel kullanıcıları (çalışanlar).', [
                'q' => P::string('Ad / e-posta içinde arar.'),
                'page' => P::integer('Sayfa numarası.'),
            ]),
            new ApiTool('get_user_options', 'api.settings.users.create', 'Kullanıcı formu seçenekleri', 'Durumlar ve atayabileceğiniz görevler.'),
            new ApiTool('create_user', 'api.settings.users.store', 'Kullanıcı ekle', 'Panel kullanıcısı ekler; hoş geldin (parola belirleme) e-postası gider.', [
                'name' => P::string('Ad soyad.', true),
                'email' => P::string('E-posta.', true),
                'status' => P::string('Durum.', true, ['active', 'passive', 'draft']),
                'role' => P::string('Görev adı (get_user_options → roles).', true),
                'email_verified' => P::boolean('E-postayı onaylı say.'),
            ]),
            new ApiTool('get_user', 'api.settings.users.show', 'Kullanıcı', 'Kullanıcı, işlem geçmişi ve yönetilebilirlik.', ['user' => $user]),
            new ApiTool('verify_user_email', 'api.settings.users.email.verify', 'Kullanıcı e-postasını onayla', 'E-postayı onaylanmış işaretler.', ['user' => $user]),
            new ApiTool('change_user_email', 'api.settings.users.email.change', 'Kullanıcı e-postasını değiştir', 'Yeni adrese onay bağlantısı gönderir.', [
                'user' => $user,
                'email' => P::string('Yeni e-posta.', true),
            ]),
            new ApiTool('set_user_status', 'api.settings.users.status', 'Kullanıcı durumu', 'Kullanıcıyı aktif / pasif yapar.', [
                'user' => $user,
                'status' => P::string('active | passive.', true, ['active', 'passive']),
            ]),
            new ApiTool('set_user_role', 'api.settings.users.role', 'Kullanıcı görevi', 'Kullanıcının görevini değiştirir.', [
                'user' => $user,
                'role' => P::string('Görev adı.', true),
            ]),
            new ApiTool('list_roles', 'api.settings.roles.index', 'Görevler', 'Görevler (roller), izin ve kullanıcı sayılarıyla.', [
                'q' => P::string('Ad içinde arar.'),
                'page' => P::integer('Sayfa numarası.'),
            ]),
            new ApiTool('get_role_options', 'api.settings.roles.create', 'Görev formu seçenekleri', 'Gruplu izin listesi.'),
            new ApiTool('create_role', 'api.settings.roles.store', 'Görev ekle', 'Görev ekler.', [
                'name' => P::string('Görev adı.', true),
                'permissions' => $permissions,
            ]),
            new ApiTool('get_role', 'api.settings.roles.show', 'Görev', 'Görev ve izinleri.'),
            new ApiTool('update_role', 'api.settings.roles.update', 'Görevi güncelle', 'Görevin izinlerini (tam liste) ve sistem görevi değilse adını günceller.', [
                'name' => P::string('Yeni ad (sistem görevlerinde gönderilmez).'),
                'permissions' => $permissions,
            ]),
            new ApiTool('delete_role', 'api.settings.roles.destroy', 'Görevi sil', 'Görevi siler (sistem görevleri ve kullanıcısı olan görev silinemez).'),
            new ApiTool('list_permissions', 'api.settings.permissions.index', 'İzinler', 'İzinler, gruplu.'),
            new ApiTool('list_deleted_permissions', 'api.settings.permissions.deleted', 'Silinmiş izinler', 'Silinmiş (geri alınabilir) izinler.'),
            new ApiTool('create_permission', 'api.settings.permissions.store', 'İzin ekle', 'İzin ekler.', [
                'name' => P::string('İzin adı (küçük harf, nokta, tire; ör. panel.rapor.index).', true),
                'group' => P::string('Grup.'),
                'label' => P::string('Görünen ad.'),
            ]),
            new ApiTool('update_permission', 'api.settings.permissions.update', 'İzni güncelle', 'İznin grup ve görünen adını günceller.', [
                'group' => P::string('Grup.'),
                'label' => P::string('Görünen ad.'),
            ]),
            new ApiTool('delete_permission', 'api.settings.permissions.destroy', 'İzni sil', 'İzni siler (geri alınabilir).'),
            new ApiTool('restore_permission', 'api.settings.permissions.restore', 'İzni geri al', 'Silinmiş izni geri alır.'),
            new ApiTool('force_delete_permission', 'api.settings.permissions.force-delete', 'İzni kalıcı sil', 'Silinmiş izni kalıcı olarak siler.', [], destructive: true),
            new ApiTool('discover_permissions', 'api.settings.permissions.discover', 'Rotalardan keşfet', 'İzni henüz olmayan panel rotaları.'),
            new ApiTool('add_discovered_permissions', 'api.settings.permissions.bulk-store', 'Keşfedilenleri ekle', 'Keşfedilen rotaları izin olarak ekler.', [
                'names' => P::array('Rota (izin) adları.', true),
            ]),
        ];
    }
}
