import type { UserStatus } from './user-status';

/** Servis alanının paylaşılan tipleri (backend Resource'larının aynası). */

export type CustomerType = 'individual' | 'corporate';

export type ServiceStatusRef = {
    code: string;
    name: string;
    color: string;
};

/**
 * Müşteri: member kullanıcı + hesap (cari kart) + adres (MemberResource).
 * `id` kullanıcı kimliğidir (Müşteriler rotaları); cihaz ve servisler
 * `account_id` ile bağlanır.
 */
export type Customer = {
    id: string;
    name: string;
    status: UserStatus;
    email_verified_at: string | null;
    last_login_at: string | null;
    created_at: string;
    email: string | null;
    phone: string | null;
    phone_display: string | null;
    /** Üyelik (üye alanına giriş) açıldıysa tarihi. */
    app_access_at: string | null;
    account_id: string | null;
    type: CustomerType;
    type_label: string;
    /** Kurumsalda ticari unvan; `name` firma adıdır (listelerde o yazar). */
    legal_name?: string | null;
    tax_number: string | null;
    tax_office: string | null;
    notes: string | null;
    /** KVKK: kişisel veriler silindiyse tarihi. */
    anonymized_at?: string | null;
    city_id: string | null;
    district_id: string | null;
    city: string | null;
    district: string | null;
    address: string | null;
    postal_code?: string | null;
    /** Kurumsal müşterinin yetkilileri (kartta ve formda gelir). */
    contacts?: CustomerContact[];
};

/** Kurumsal müşterinin yetkili kişisi. */
export type CustomerContact = {
    id: string;
    name: string;
    /** Firmadaki görevi (isteğe bağlı). */
    position: string | null;
    email: string | null;
    phone: string | null;
    phone_display: string | null;
};

export type Equipment = {
    id: string;
    label: string;
    account_id: string;
    customer?: { id: string; name: string; member_id: string | null } | null;
    equipment_category_id: string | null;
    equipment_brand_id: string | null;
    category?: string | null;
    brand?: string | null;
    model: string | null;
    serial_no: string | null;
    notes: string | null;
    service_records_count?: number;
    /** Son servis kaydı (Cihazlar listesinde). */
    latest_service_id?: string | null;
    created_at: string;
};

export type ServiceItem = {
    id: string;
    /** Fiyat listesinden seçildiyse kaynak kalem (değerler kopyadır). */
    price_item_id: string | null;
    type: 'labor' | 'part';
    type_label: string;
    description: string;
    quantity: string;
    /** Kuruş, KDV hariç. */
    unit_price: number;
    tax_rate: string;
    line_subtotal: number;
    line_tax: number;
    line_total: number;
    /** Modülün kaleme düştüğü not (ör. "Garanti kapsamında"). */
    note: string | null;
    /** Müşteriye ücretsiz kalem (ödenecek tutara girmez). */
    free: boolean;
};

/** Toplamdan düşülen (ücretsiz kalemler); ödenecek = toplam ise null. */
export type ServiceDeduction = { label: string; amount: number } | null;

export type ServicePayment = {
    id: string;
    amount: number;
    method: string;
    method_label: string;
    paid_at: string;
    received_by: string | null;
    note: string | null;
};

/** Kargo gönderisi: firma, takip no ve (firmanın şablonu varsa) takip bağlantısı. */
export type ServiceCargo = {
    carrier_id?: string | null;
    carrier: string | null;
    tracking_number: string | null;
    tracking_url?: string | null;
};

export type ServiceRecordListItem = {
    id: string;
    number: string;
    status?: ServiceStatusRef;
    is_closed: boolean | null;
    customer?: {
        id: string;
        /** Müşteriler ekranındaki kayıt (kullanıcı) kimliği. */
        member_id: string | null;
        name: string;
        type: CustomerType;
        phone: string | null;
        phone_display: string | null;
        email: string | null;
        deleted: boolean;
    };
    equipment?: {
        id: string;
        label: string;
        serial_no: string | null;
        category_id?: string | null;
        deleted: boolean;
    };
    complaint: string;
    /** Kabulde seçilen tanımlı arızalar (ad listesi). */
    faults: string[];
    /** Kabuldeki hasarlar (ad listesi). */
    damages: string[];
    /** Cihazı müşteri dışında biri getirdiyse. */
    dropoff: {
        name: string;
        phone: string | null;
        phone_display: string | null;
        relation: string | null;
    } | null;
    /** Cihaz kargoyla geldiyse: firma (adı dondurulmuş) ve takip no. */
    arrival?: ServiceCargo | null;
    /** Takip sayfasının şifresi (kabul fişinde yazar). */
    tracking_code?: string | null;
    /** Kabulde bırakılan aksesuarlar (ad listesi). */
    accessories: string[] | null;
    intake_note: string | null;
    received_at: string;
    delivered_at: string | null;
    cancelled_at: string | null;
    cancel_reason: string | null;
    /** Tutarlar kuruştur. */
    subtotal: number;
    tax_total: number;
    total: number;
    payable: number;
    paid_total: number;
    balance: number;
};

/** Arıza tespiti sürümü; `internal_note` müşteriye gösterilmez. */
export type ServiceDiagnosis = {
    id: string;
    revision: number;
    finding: string;
    work: string | null;
    internal_note: string | null;
    user: string | null;
    created_at: string;
};

export type ServiceRecordDetail = ServiceRecordListItem & {
    received_by: string | null;
    items: ServiceItem[];
    deduction: ServiceDeduction;
    payments: ServicePayment[];
    notes: {
        id: string;
        note: string;
        user: string | null;
        created_at: string;
    }[];
    /** Yalnız Genel sekmesinde yüklenir; en yenisi önce (ilki geçerli). */
    diagnoses?: ServiceDiagnosis[];
    status_changes: {
        id: string;
        from_name: string | null;
        to_code: string;
        to_name: string;
        note: string | null;
        changed_by: string | null;
        changed_at: string;
    }[];
    delivery: {
        recipient_name: string;
        recipient_phone: string | null;
        recipient_relation: string | null;
        delivered_by: string | null;
        delivered_at: string;
        note: string | null;
        /** Kargoyla gönderildiyse firma, takip no ve takip bağlantısı. */
        cargo: ServiceCargo | null;
    } | null;
};

export type StatusTransition = ServiceStatusRef & {
    /** Engel varsa nedeni; null = geçilebilir. */
    blocked: string | null;
    /** Bu geçişte form açılır: teslim öncesi kontrol ya da modül alanları (yuva: `service.transition.fields`). */
    fields?: boolean;
    /** "Hazır"a geçerken işaretlenecek teslim öncesi kontrol maddeleri (yoksa boş). */
    checks?: string[];
};

/** Fiş ve takip sayfasının ortak içeriği (App\Support\Service\ServiceDocument). */
export type ServiceDocumentSection = {
    title: string;
    rows?: [string, string][];
    text?: string | null;
    /** Gömülü görsel (ör. müşteri imzası). */
    image?: { src: string; alt: string };
};

export type ServiceDocument = {
    kind: 'intake' | 'delivery' | 'tracking';
    /** Kurumsal bilgiler (App\Support\BusinessProfile) + fiş alt notu. */
    business: {
        name: string;
        title: string | null;
        logo: string;
        phone: string | null;
        email: string | null;
        website: string | null;
        /** Tam adres: açık adres + "posta kodu ilçe / il" satırı. */
        address: string | null;
        street: string | null;
        postal_code: string | null;
        district: string | null;
        city: string | null;
        tax_office: string | null;
        tax_number: string | null;
        tax_line: string | null;
        terms: string | null;
    };
    number: string;
    status: { code: string | null; name: string | null; color: string | null };
    received_at: string | null;
    delivered_at: string | null;
    cancelled_at: string | null;
    customer: { name: string; phone: string | null };
    equipment: { label: string | null; serial_no: string | null };
    complaint: string;
    /** Seçilen tanımlı arızalar, virgülle. */
    faults: string | null;
    /** Kabuldeki hasarlar, virgülle. */
    damages: string | null;
    /** Cihaz kargoyla geldiyse (firma ve takip no isteğe bağlı). */
    arrival: ServiceCargo | null;
    /** Cihazı getiren (müşteri değilse); takip sayfasında null. */
    dropoff: {
        name: string;
        relation: string | null;
        phone: string | null;
    } | null;
    accessories: string | null;
    intake_note: string | null;
    /** Geçerli arıza tespitinin müşteriye görünen kısmı (kabul fişinde yok). */
    diagnosis: { finding: string; work: string | null } | null;
    items: {
        type: string;
        description: string;
        note: string | null;
        free: boolean;
        quantity: string;
        tax_rate: string;
        line_total: string;
    }[];
    totals: {
        subtotal: string;
        tax_total: string;
        /** Toplamdan düşülen satır (biçimli, eksi). */
        deduction: { label: string; amount: string } | null;
        /** Ödenecek tutar. */
        total: string;
        paid: string;
        balance: string;
        has_balance: boolean;
    } | null;
    delivery: {
        recipient_name: string | null;
        recipient_relation: string | null;
        delivered_at: string | null;
        /** Kargoyla gönderildiyse firma, takip no ve takip bağlantısı. */
        cargo: ServiceCargo | null;
    } | null;
    sections: ServiceDocumentSection[];
};

/** Müşteriye gösterilen durum geçmişi adımı (not ve kişi yok). */
export type ServiceHistoryStep = { name: string; at: string | null };

/** Üye alanındaki servis listesi satırı (App\Http\Controllers\App\Service\ServicesController::listItem). */
export type MemberServiceItem = {
    id: string;
    number: string;
    status: { name: string | null; color: string | null };
    equipment: { label: string | null; serial_no: string | null };
    received_at: string | null;
    delivered_at: string | null;
    balance: string | null;
};
