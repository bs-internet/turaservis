import { usePage } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';
import type { ComponentType } from 'react';

/**
 * Ön yüz uzantı yuvaları. Çekirdek ekranlar adlandırılmış bir yuva (`<Slot>`)
 * bırakır; modüller kendi bileşenlerini `registerSlot()` ile o yuvaya koyar.
 * Modüllerin kayıtları `resources/js/extensions.ts` (modül paketinde) dosyasında
 * yapılır; çekirdek bu dosyaları uygulama açılırken yükler (bkz. ../extensions.ts).
 *
 * Her kayıt, onu yapan modül paketiyle (ör. `bsinternet/turaservis-ekip`) işaretlenir.
 * Panelden kapatılan modülün dosyaları derlemede kalır ama kayıtları gösterilmez:
 * `<Slot>` yalnız açık modüllerin (paylaşılan `modules` prop'u) bileşenlerini çizer.
 *
 * Bilinen yuvalar (bileşenin aldığı prop'larla):
 *
 * - `panel.dashboard.widgets` — pano.
 * - `top-bar.actions` — üst çubuk düğmeleri.
 * - `service.show.main`, `service.show.aside` — servis Genel sekmesi kartları
 *   ({ record, extensions }).
 * - `service.intake.fields` — kabul formu ({@link FormExtensionProps}).
 * - `service.item.fields` — işlem kalemi formu ({@link FormExtensionProps}; context: { item };
 *   fields.price_item_id: fiyat listesinden seçilen kalem, boşsa elle girilmiş).
 * - `service.deliver.fields` — teslim penceresi ({@link FormExtensionProps}; context: { record }).
 * - `service.transition.fields` — durum adımı penceresi ({@link FormExtensionProps}; context: { record, to }).
 *   Sunucu geçişte form istediğini `service.transition.fields` filtresiyle bildirir.
 * - `service.intake.equipment` — kabulde yeni cihaz formu ({@link FormExtensionProps}; fields: kategori, marka, model, seri no).
 * - `customer.form.fields`, `equipment.form.fields` — müşteri / cihaz formu ({@link FormExtensionProps}).
 * - `service.actions` — servis kaydı başlığındaki akış düğmeleri ({ record }).
 * - `settings.service.sections` — Servis Ayarları'nda modülün kendi formlu bölümü
 *   ({ extensions }; veri sunucuda `settings.service.values` filtresinden).
 * - `equipment.show` — cihaz kartı bölümleri ({ equipment, extensions }).
 * - `tracking.sections` — müşterinin takip sayfası ({ doc, extensions }).
 * - `app.service.show` — üye alanı servis detayı ({ doc, extensions }).
 * - `{service|customer|equipment}.cell.{anahtar}` — liste sütunu hücresi ({ value, id }).
 *
 * Sekmeler: müşteri kartına sekme `registerTab('customer', …)` ile eklenir
 * (bileşen { customer, extensions } alır). Servis kaydına sekme sunucudan
 * eklenir (ExtensionRegistry::tab(), ayrı sayfa).
 *
 * Form yuvalarındaki alanların değerleri formun `extensions` nesnesine yazılır
 * (`extensions.{modül}.{alan}`); sunucuda modül kuralını ilgili kancayla ekler
 * (`service.intake.rules`, `service.item.rules`, `service.deliver.rules`,
 * `service.transition.rules`, `customer.rules`, `equipment.rules`).
 */

type Entry = {
    component: ComponentType<never>;
    order: number;
    /** Kaydı yapan modül paketi; çekirdeğin kendi kaydıysa null. */
    module: string | null;
};

const slots = new Map<string, Entry[]>();

let loadingModule: string | null = null;

export function registerSlot<P extends object>(
    name: string,
    component: ComponentType<P>,
    order = 100,
): void {
    const list = slots.get(name) ?? [];
    list.push({
        component: component as ComponentType<never>,
        order,
        module: loadingModule,
    });
    list.sort((a, b) => a.order - b.order);
    slots.set(name, list);
}

/**
 * Modüllerin `extensions.ts` dosyalarını sırayla yükler; her dosyanın yaptığı
 * kayıtlar yolundaki paket adıyla (`vendor/{vendor}/{paket}/…`) işaretlenir.
 */
export async function loadModuleExtensions(
    loaders: Record<string, () => Promise<unknown>>,
): Promise<void> {
    for (const [path, load] of Object.entries(loaders)) {
        loadingModule = /vendor\/([^/]+\/[^/]+)\//.exec(path)?.[1] ?? null;

        try {
            await load();
        } finally {
            loadingModule = null;
        }
    }
}

function activeEntries(name: string, modules: string[]): Entry[] {
    return (slots.get(name) ?? []).filter(
        (entry) => entry.module === null || modules.includes(entry.module),
    );
}

/** Yuvada açık bir modülün (ya da çekirdeğin) bileşeni var mı? */
export function useHasSlot(name: string): boolean {
    const { modules = [] } = usePage().props;

    return activeEntries(name, modules).length > 0;
}

export function Slot<P extends object>({
    name,
    ...props
}: { name: string } & P) {
    const { modules = [] } = usePage().props;

    return (
        <>
            {activeEntries(name, modules).map(({ component }, i) => {
                const Component = component as ComponentType<typeof props>;

                return <Component key={i} {...props} />;
            })}
        </>
    );
}

type TabEntry = {
    key: string;
    title: string;
    icon?: LucideIcon;
    component: ComponentType<never>;
    order: number;
    module: string | null;
};

const tabs = new Map<string, TabEntry[]>();

/**
 * Müşteri kartına (sayfa içi) sekme ekler. Bileşen kartın verisini ve
 * modülün sunucuda `ExtensionRegistry::detail()` ile verdiği veriyi alır.
 */
export function registerTab<P extends object>(
    target: 'customer',
    tab: {
        key: string;
        title: string;
        icon?: LucideIcon;
        component: ComponentType<P>;
        order?: number;
    },
): void {
    const list = tabs.get(target) ?? [];
    list.push({
        key: tab.key,
        title: tab.title,
        icon: tab.icon,
        component: tab.component as ComponentType<never>,
        order: tab.order ?? 100,
        module: loadingModule,
    });
    list.sort((a, b) => a.order - b.order);
    tabs.set(target, list);
}

/** Açık modüllerin bu hedefe eklediği sekmeler. */
export function useExtensionTabs(target: 'customer'): TabEntry[] {
    const { modules = [] } = usePage().props;

    return (tabs.get(target) ?? []).filter(
        (entry) => entry.module === null || modules.includes(entry.module),
    );
}

type ExtensionScalar = string | number | boolean | null;

/** Modül alanının değeri: düz değer, liste ya da bir düzey iç içe nesne. */
export type ExtensionValue =
    | ExtensionScalar
    | ExtensionScalar[]
    | Record<string, ExtensionScalar | ExtensionScalar[]>;

/** Formların `extensions` alanı: anahtar (ör. modül adı) → değer. */
export type ExtensionValues = Record<string, ExtensionValue>;

/** Form yuvasındaki modül bileşeninin aldığı prop'lar. */
export type FormExtensionProps<TContext = unknown> = {
    /** Formun `extensions` nesnesi (anahtar: modül adı, değer: modülün alanları). */
    values: ExtensionValues;
    setValue: (key: string, value: ExtensionValue) => void;
    /** `extensions.` önekiyle gelen doğrulama hataları, önek atılmış. */
    errors: Record<string, string>;
    context?: TContext;
    /**
     * Formun çekirdek alanları (ör. kalemde description, unit_price, tax_rate).
     * Modül bunları okuyup `setField` ile doldurabilir (fiyat listesinden seçim,
     * model kataloğundan öneri).
     */
    fields: Record<string, string>;
    setField: (key: string, value: string) => void;
};

/**
 * Form içine modül alanı yuvası. Değerler formun `extensions` alanında tutulur.
 */
export function FormExtensionSlot<TContext = unknown>({
    name,
    values,
    onChange,
    errors,
    context,
    fields = {},
    setField = () => {},
}: {
    name: string;
    values: ExtensionValues;
    onChange: (next: ExtensionValues) => void;
    errors: Partial<Record<string, string>>;
    context?: TContext;
    fields?: Record<string, string>;
    setField?: (key: string, value: string) => void;
}) {
    const own: Record<string, string> = {};

    for (const [key, message] of Object.entries(errors)) {
        if (key.startsWith('extensions.') && message) {
            own[key.slice('extensions.'.length)] = message;
        }
    }

    return (
        <Slot
            name={name}
            values={values}
            setValue={(key: string, value: ExtensionValue) =>
                onChange({ ...values, [key]: value })
            }
            errors={own}
            context={context}
            fields={fields}
            setField={setField}
        />
    );
}
