import { router, useForm } from '@inertiajs/react';
import {
    CircleCheck,
    CircleDollarSign,
    Ban,
    ChevronDown,
    Copy,
    ExternalLink,
    History,
    LayoutList,
    MessageSquareText,
    PackageCheck,
    Play,
    Printer,
    Receipt,
    RotateCcw,
    Send,
    Truck,
    Wrench,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent, ReactNode } from 'react';
import { toast } from 'sonner';
import { FormField, SelectInput } from '@/components/panel/form';
import { FormSheet } from '@/components/panel/form-sheet';
import { LinkTabs } from '@/components/panel/link-tabs';
import { PageHeader } from '@/components/panel/page';
import { StatusPill } from '@/components/panel/status-pill';
import { CargoFields } from '@/components/service/cargo-fields';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { FormExtensionSlot, Slot } from '@/lib/extensions';
import type { ExtensionValues } from '@/lib/extensions';
import { formatMinor, inputToMinor, minorToInput } from '@/lib/money';
import { resolveNavIcon } from '@/lib/navigation-icons';
import { cn } from '@/lib/utils';
import {
    cancel,
    charges,
    deliver,
    history,
    payments as paymentsPage,
    notes,
    receipt,
    email as sendEmail,
    show,
    start,
    status as changeStatus,
} from '@/routes/panel/service';
import type {
    CarrierOption,
    DetailExtensions,
    ExtensionTab,
    Option,
    ServiceRecordDetail,
    StatusTransition,
} from '@/types';

/**
 * Kayıt detayı sekmelerinin ortak prop'ları (App\Support\Service\ServiceRecordPage).
 * Modüllerin sekme sayfaları da aynı prop'ları alır ve ServiceRecordShell ile sarılır.
 */
export type ServiceRecordPageProps = {
    record: { data: ServiceRecordDetail };
    transitions: StatusTransition[];
    /** Teslim / iptal engeli (yoksa null). */
    closing: { deliver: string | null; cancel: string | null };
    /** Müşterinin imzalı takip bağlantısı (fişteki QR ile aynı). */
    trackingUrl: string;
    /** Ödeme yöntemleri (teslim penceresi ve Ödemeler sekmesi). */
    paymentMethods: Option[];
    /** Aktif kargo firmaları (teslimde "Kargoyla gönder", kayıtta "Kargoyla geldi"). */
    carriers?: CarrierOption[];
    /** Modüllerin eklediği sekmeler (ExtensionRegistry::tab()). */
    extensionTabs?: ExtensionTab[];
    /** Modüllerin bu kayda verdiği veri (ExtensionRegistry::detail()). */
    extensions?: DetailExtensions;
};

function DeliverSheet({
    record,
    methods,
    carriers,
    onClose,
}: {
    record: ServiceRecordDetail;
    methods: Option[];
    carriers: CarrierOption[];
    onClose: () => void;
}) {
    const owed = record.balance > 0;
    const form = useForm<{
        /** Elden teslim ya da kargoyla gönderim. */
        method: 'hand' | 'cargo';
        carrier_id: string;
        tracking_number: string;
        recipient_name: string;
        recipient_phone: string;
        recipient_relation: string;
        note: string;
        payment_amount: string;
        payment_method: string;
        unpaid: boolean;
        extensions: ExtensionValues;
    }>({
        // Kargoyla gelen cihaz çoğunlukla kargoyla geri gider.
        method: record.arrival ? 'cargo' : 'hand',
        carrier_id:
            record.arrival?.carrier_id &&
            carriers.some(
                (carrier) => carrier.id === record.arrival?.carrier_id,
            )
                ? record.arrival.carrier_id
                : '',
        tracking_number: '',
        recipient_name: record.customer?.name ?? '',
        recipient_phone: record.customer?.phone_display ?? '',
        recipient_relation: '',
        note: '',
        // Kalan borç hazır gelir: ödeme unutulmaz.
        payment_amount: owed ? minorToInput(record.balance) : '',
        payment_method: String(methods[0]?.value ?? 'cash'),
        unpaid: false,
        extensions: {},
    });

    const paying = inputToMinor(form.data.payment_amount) ?? 0;
    const remaining = Math.max(record.balance - paying, 0);

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(deliver(record.id).url, {
            preserveScroll: true,
            onSuccess: onClose,
        });
    };

    const cargo = form.data.method === 'cargo';

    return (
        <FormSheet
            title="Teslim et"
            description={
                cargo
                    ? 'Kargo firmasını ve takip numarasını girin; takip bağlantısı müşteriye gönderilir.'
                    : 'Cihazı teslim alan kişiyi yazın.'
            }
            onSubmit={submit}
            onClose={onClose}
            processing={form.processing}
            submitLabel={
                cargo
                    ? 'Kargoya verildi olarak kaydet'
                    : owed && paying > 0
                      ? 'Ödemeyi al ve teslim et'
                      : 'Teslim et'
            }
            submitIcon={cargo ? <Truck /> : <PackageCheck />}
        >
            <div className="grid grid-cols-2 gap-2">
                <Button
                    type="button"
                    variant={cargo ? 'outline' : 'default'}
                    onClick={() => form.setData('method', 'hand')}
                >
                    <PackageCheck />
                    Elden teslim
                </Button>
                <Button
                    type="button"
                    variant={cargo ? 'default' : 'outline'}
                    onClick={() => form.setData('method', 'cargo')}
                >
                    <Truck />
                    Kargoyla gönder
                </Button>
            </div>
            {cargo && (
                <CargoFields
                    idPrefix="deliver"
                    required
                    carriers={carriers}
                    carrierId={form.data.carrier_id}
                    trackingNumber={form.data.tracking_number}
                    onCarrierChange={(value) =>
                        form.setData('carrier_id', value)
                    }
                    onTrackingNumberChange={(value) =>
                        form.setData('tracking_number', value)
                    }
                    errors={{
                        carrier: form.errors.carrier_id,
                        tracking_number: form.errors.tracking_number,
                    }}
                />
            )}
            {owed && (
                <div className="flex flex-col gap-4 rounded-lg border border-amber-300 bg-amber-50 p-4 dark:border-amber-800 dark:bg-amber-950/40">
                    <div className="flex items-start gap-2 text-sm">
                        <CircleDollarSign className="mt-0.5 size-4 shrink-0 text-amber-700 dark:text-amber-400" />
                        <div>
                            <div className="font-semibold text-amber-900 dark:text-amber-200">
                                Ödeme alınacak: {formatMinor(record.balance)}
                            </div>
                            <div className="text-amber-800 dark:text-amber-300">
                                Toplam {formatMinor(record.payable)} · Ödenen{' '}
                                {formatMinor(record.paid_total)}
                            </div>
                        </div>
                    </div>
                    <div className="grid grid-cols-2 gap-3">
                        <FormField
                            label="Alınan ödeme"
                            htmlFor="payment_amount"
                            error={form.errors.payment_amount}
                        >
                            <Input
                                id="payment_amount"
                                inputMode="decimal"
                                value={form.data.payment_amount}
                                onChange={(event) =>
                                    form.setData(
                                        'payment_amount',
                                        event.target.value,
                                    )
                                }
                                className="bg-background"
                            />
                        </FormField>
                        <FormField
                            label="Yöntem"
                            error={form.errors.payment_method}
                        >
                            <SelectInput
                                value={form.data.payment_method}
                                onChange={(value) =>
                                    form.setData('payment_method', value)
                                }
                                options={methods}
                                triggerClassName="bg-background"
                            />
                        </FormField>
                    </div>
                    {remaining > 0 && (
                        <label className="flex items-start gap-2 text-sm">
                            <Checkbox
                                checked={form.data.unpaid}
                                onCheckedChange={(checked) =>
                                    form.setData('unpaid', checked === true)
                                }
                                className="mt-0.5 bg-background"
                            />
                            <span>
                                Ödeme sonra alınacak;{' '}
                                <strong>{formatMinor(remaining)}</strong> borçla
                                teslim et.
                            </span>
                        </label>
                    )}
                </div>
            )}
            <FormField
                label={cargo ? 'Alıcı' : 'Teslim alan'}
                htmlFor="recipient_name"
                error={form.errors.recipient_name}
                required={!cargo}
            >
                <Input
                    id="recipient_name"
                    value={form.data.recipient_name}
                    onChange={(event) =>
                        form.setData('recipient_name', event.target.value)
                    }
                />
            </FormField>
            {!cargo && (
                <>
                    <FormField
                        label="Telefon"
                        htmlFor="recipient_phone"
                        error={form.errors.recipient_phone}
                    >
                        <Input
                            id="recipient_phone"
                            type="tel"
                            value={form.data.recipient_phone}
                            onChange={(event) =>
                                form.setData(
                                    'recipient_phone',
                                    event.target.value,
                                )
                            }
                        />
                    </FormField>
                    <FormField
                        label="Yakınlık"
                        htmlFor="recipient_relation"
                        error={form.errors.recipient_relation}
                        hint="Müşterinin kendisi değilse: eşi, çalışanı…"
                    >
                        <Input
                            id="recipient_relation"
                            value={form.data.recipient_relation}
                            onChange={(event) =>
                                form.setData(
                                    'recipient_relation',
                                    event.target.value,
                                )
                            }
                        />
                    </FormField>
                </>
            )}
            <FormField
                label="Not"
                htmlFor="deliver_note"
                error={form.errors.note}
            >
                <Textarea
                    id="deliver_note"
                    rows={3}
                    value={form.data.note}
                    onChange={(event) =>
                        form.setData('note', event.target.value)
                    }
                />
            </FormField>
            <FormExtensionSlot
                name="service.deliver.fields"
                values={form.data.extensions}
                onChange={(next) => form.setData('extensions', next)}
                errors={form.errors}
                context={{ record }}
            />
        </FormSheet>
    );
}

function CancelSheet({
    recordId,
    onClose,
}: {
    recordId: string;
    onClose: () => void;
}) {
    const form = useForm({ text: '' });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(cancel(recordId).url, {
            preserveScroll: true,
            onSuccess: onClose,
        });
    };

    return (
        <FormSheet
            title="Servisi iptal et"
            description="İptal edilen kayıt kapanır; kalem eklenemez, durumu değişmez."
            onSubmit={submit}
            onClose={onClose}
            processing={form.processing}
            submitLabel="İptal et"
            submitIcon={<Ban />}
            destructive
        >
            <FormField
                label="İptal nedeni"
                htmlFor="cancel_reason"
                error={form.errors.text}
                required
            >
                <Textarea
                    id="cancel_reason"
                    rows={4}
                    value={form.data.text}
                    onChange={(event) =>
                        form.setData('text', event.target.value)
                    }
                    autoFocus
                />
            </FormField>
        </FormSheet>
    );
}

/**
 * Durum adımında form. "Hazır"a geçerken teslim öncesi kontrol maddeleri
 * (Servis Tanımları; hepsi işaretlenir) ve modül alanları: sunucu geçişte form
 * istediğini bildirir (transition.fields); modül alanları
 * `service.transition.fields` yuvasından gelir, `service.transition.rules`
 * ile doğrulanır.
 */
function TransitionSheet({
    record,
    to,
    title,
    checks,
    onClose,
}: {
    record: ServiceRecordDetail;
    to: string;
    title: string;
    checks: string[];
    onClose: () => void;
}) {
    const form = useForm<{
        status: string;
        checks: string[];
        check_note: string;
        extensions: ExtensionValues;
    }>({
        status: to,
        checks: [],
        check_note: '',
        extensions: {},
    });

    const toggle = (item: string, checked: boolean) =>
        form.setData(
            'checks',
            checked
                ? [...form.data.checks, item]
                : form.data.checks.filter((value) => value !== item),
        );

    const submit = (event: FormEvent) => {
        event.preventDefault();
        const options = { preserveScroll: true, onSuccess: onClose };

        if (record.status?.code === 'open') {
            form.post(start(record.id).url, options);
        } else {
            form.patch(changeStatus(record.id).url, options);
        }
    };

    return (
        <FormSheet
            title={title}
            onSubmit={submit}
            onClose={onClose}
            processing={form.processing}
            submitLabel={title}
            submitIcon={<CircleCheck />}
        >
            {checks.length > 0 && (
                <>
                    <FormField
                        label="Teslim öncesi kontrol"
                        hint="Bütün maddeleri işaretleyin."
                        error={form.errors.checks}
                    >
                        <div className="flex flex-col gap-2.5 rounded-lg border p-3">
                            {checks.map((item) => (
                                <label
                                    key={item}
                                    className="flex items-start gap-2 text-sm"
                                >
                                    <Checkbox
                                        checked={form.data.checks.includes(
                                            item,
                                        )}
                                        onCheckedChange={(checked) =>
                                            toggle(item, checked === true)
                                        }
                                        className="mt-0.5"
                                    />
                                    <span>{item}</span>
                                </label>
                            ))}
                        </div>
                    </FormField>
                    <FormField
                        label="Kontrol notu"
                        htmlFor="check_note"
                        error={form.errors.check_note}
                    >
                        <Textarea
                            id="check_note"
                            rows={2}
                            value={form.data.check_note}
                            onChange={(event) =>
                                form.setData('check_note', event.target.value)
                            }
                            placeholder="İsteğe bağlı"
                        />
                    </FormField>
                </>
            )}
            <FormExtensionSlot
                name="service.transition.fields"
                values={form.data.extensions}
                onChange={(next) => form.setData('extensions', next)}
                errors={form.errors}
                context={{ record, to }}
            />
        </FormSheet>
    );
}

/** Fişi (PDF ekli) e-postayla gönderir: müşterinin adresi hazır gelir. */
function EmailSheet({
    record,
    onClose,
}: {
    record: ServiceRecordDetail;
    onClose: () => void;
}) {
    const delivered = record.delivered_at !== null;
    const form = useForm({
        type: delivered ? 'delivery' : 'intake',
        email: record.customer?.email ?? '',
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(sendEmail(record.id).url, {
            preserveScroll: true,
            onSuccess: onClose,
        });
    };

    return (
        <FormSheet
            title="E-postayla gönder"
            description="Fişin PDF'i e-postaya eklenir; e-postada servis durumunu gösteren bağlantı da bulunur."
            onSubmit={submit}
            onClose={onClose}
            processing={form.processing}
            submitLabel="Gönder"
            submitIcon={<Send />}
        >
            <FormField label="Belge" error={form.errors.type} required>
                <SelectInput
                    value={form.data.type}
                    onChange={(value) => form.setData('type', value)}
                    options={[
                        { value: 'intake', label: 'Servis kayıt fişi' },
                        ...(delivered
                            ? [{ value: 'delivery', label: 'Teslim fişi' }]
                            : []),
                    ]}
                />
            </FormField>
            <FormField
                label="E-posta adresi"
                htmlFor="document_email"
                error={form.errors.email}
                hint={
                    record.customer?.email
                        ? 'Müşterinin kayıtlı adresi; başka adres yazılabilir.'
                        : 'Müşterinin kayıtlı e-postası yok; adresi yazın.'
                }
                required
            >
                <Input
                    id="document_email"
                    type="email"
                    value={form.data.email}
                    onChange={(event) =>
                        form.setData('email', event.target.value)
                    }
                    autoFocus
                />
            </FormField>
        </FormSheet>
    );
}

/**
 * Servis kaydı detayının çerçevesi: numara, durum ve eylemler (fiş, durum
 * değiştir, iptal, teslim) her sekmede aynı; altında sekme şeridi ve sekmenin
 * kendi içeriği. Sekmeler ayrı sayfalardır (Genel, İşlemler, Notlar, Geçmiş).
 */
export function ServiceRecordShell({
    record,
    transitions,
    closing,
    trackingUrl,
    paymentMethods,
    carriers = [],
    extensionTabs = [],
    children,
}: Omit<ServiceRecordPageProps, 'record'> & {
    record: ServiceRecordDetail;
    children: ReactNode;
}) {
    const [sheet, setSheet] = useState<'deliver' | 'cancel' | 'email' | null>(
        null,
    );
    const [statusProcessing, setStatusProcessing] = useState(false);
    // Form isteyen durum adımı (teslim öncesi kontrol, modül alanları).
    const [stepForm, setStepForm] = useState<{
        to: string;
        title: string;
        checks: string[];
    } | null>(null);
    const closed = record.is_closed === true;
    const statusCode = record.status?.code;
    // Durum elle seçilmez; akışın sıradaki adımı düğmedir:
    // Kabul edildi → İşleme al → (işlemler) → İşlem bitti, teslime hazır →
    // Teslim et. Hazır'da yeniden işleme alınabilir; modül durumundan
    // (ör. Onay bekliyor) işleme dönülür. İptal her açık durumda ayrı düğme.
    const steps: {
        code: string;
        label: string;
        icon: LucideIcon;
        primary: boolean;
    }[] =
        statusCode === 'open'
            ? [
                  {
                      code: 'in_progress',
                      label: 'İşleme al',
                      icon: Play,
                      primary: true,
                  },
              ]
            : statusCode === 'in_progress'
              ? [
                    {
                        code: 'ready',
                        label: 'İşlem bitti, teslime hazır',
                        icon: CircleCheck,
                        primary: true,
                    },
                ]
              : statusCode === 'ready'
                ? [
                      {
                          code: 'in_progress',
                          label: 'Yeniden işleme al',
                          icon: RotateCcw,
                          primary: false,
                      },
                  ]
                : [
                      {
                          code: 'in_progress',
                          label: 'İşleme devam et',
                          icon: Play,
                          primary: true,
                      },
                  ];
    const stepButtons = steps
        .map((step) => ({
            ...step,
            transition: transitions.find(
                (transition) => transition.code === step.code,
            ),
        }))
        .filter((step) => step.transition !== undefined);

    const copyTrackingUrl = () => {
        void navigator.clipboard
            .writeText(trackingUrl)
            .then(() => toast.success('Takip bağlantısı kopyalandı.'))
            .catch(() => toast.error('Bağlantı kopyalanamadı.'));
    };

    // "İşleme al" listedeki ve kabul ekranındaki ile aynı uç (tek yetki).
    const takeIn = () =>
        router.post(
            start(record.id).url,
            {},
            {
                preserveScroll: true,
                onStart: () => setStatusProcessing(true),
                onFinish: () => setStatusProcessing(false),
            },
        );

    const moveTo = (code: string) => {
        router.patch(
            changeStatus(record.id).url,
            { status: code },
            {
                preserveScroll: true,
                onStart: () => setStatusProcessing(true),
                onFinish: () => setStatusProcessing(false),
            },
        );
    };

    const paymentsOpen =
        record.payments.length > 0 ||
        (record.cancelled_at === null &&
            (statusCode === 'ready' || record.delivered_at !== null));

    // Çekirdeğin sekmeleri 10–40 sırasında; modül sekmeleri kendi sırasıyla araya girer.
    const tabs = [
        { title: 'Genel', href: show(record.id), icon: LayoutList, order: 10 },
        {
            title: 'Servis İşlemleri',
            href: charges(record.id),
            icon: Wrench,
            count: record.items.length,
            order: 20,
        },
        // Ödeme yalnız teslim edilecek (teslime hazır) ya da teslim edilmiş
        // kayıtta alınır; iş sürerken sekme görünmez.
        ...(paymentsOpen
            ? [
                  {
                      title: 'Ödemeler',
                      href: paymentsPage(record.id),
                      icon: Receipt,
                      count: record.payments.length,
                      order: 25,
                  },
              ]
            : []),
        {
            title: 'Notlar',
            href: notes(record.id),
            icon: MessageSquareText,
            count: record.notes.length,
            order: 30,
        },
        {
            title: 'Geçmiş',
            href: history(record.id),
            icon: History,
            order: 40,
        },
        ...extensionTabs.map((tab) => ({
            title: tab.title,
            href: tab.href,
            icon: resolveNavIcon(tab.icon),
            count: tab.count ?? undefined,
            order: tab.order,
        })),
    ].sort((a, b) => a.order - b.order);

    return (
        <div className="flex flex-1 flex-col">
            <PageHeader
                title={<span className="tabular-nums">{record.number}</span>}
                badge={
                    record.status && (
                        <StatusPill
                            name={record.status.name}
                            color={record.status.color}
                        />
                    )
                }
                description={
                    <>
                        {record.customer?.name} · {record.equipment?.label}
                        {record.equipment?.serial_no &&
                            ` · ${record.equipment.serial_no}`}
                    </>
                }
                actions={
                    // Telefonda iki sütun; akışın ana adımı en üstte, tam genişlikte.
                    <div className="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap sm:items-center">
                        <DropdownMenu>
                            <DropdownMenuTrigger asChild>
                                <Button variant="outline">
                                    <Printer />
                                    Fiş
                                    <ChevronDown />
                                </Button>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent align="end" className="w-56">
                                <DropdownMenuItem asChild>
                                    <a
                                        href={
                                            receipt(
                                                {
                                                    record: record.id,
                                                    type: 'intake',
                                                },
                                                { query: { print: 1 } },
                                            ).url
                                        }
                                        target="_blank"
                                        rel="noopener"
                                    >
                                        <Printer />
                                        Kayıt fişi
                                    </a>
                                </DropdownMenuItem>
                                {record.delivered_at && (
                                    <DropdownMenuItem asChild>
                                        <a
                                            href={
                                                receipt(
                                                    {
                                                        record: record.id,
                                                        type: 'delivery',
                                                    },
                                                    { query: { print: 1 } },
                                                ).url
                                            }
                                            target="_blank"
                                            rel="noopener"
                                        >
                                            <PackageCheck />
                                            Teslim fişi
                                        </a>
                                    </DropdownMenuItem>
                                )}
                                <DropdownMenuItem
                                    onSelect={() => setSheet('email')}
                                >
                                    <Send />
                                    E-postayla gönder
                                </DropdownMenuItem>
                                <DropdownMenuSeparator />
                                <DropdownMenuItem onSelect={copyTrackingUrl}>
                                    <Copy />
                                    Takip bağlantısını kopyala
                                </DropdownMenuItem>
                                <DropdownMenuItem asChild>
                                    <a
                                        href={trackingUrl}
                                        target="_blank"
                                        rel="noopener"
                                    >
                                        <ExternalLink />
                                        Takip sayfasını aç
                                    </a>
                                </DropdownMenuItem>
                            </DropdownMenuContent>
                        </DropdownMenu>
                        {!closed && (
                            <>
                                <Button
                                    variant="outline"
                                    disabled={closing.cancel !== null}
                                    title={closing.cancel ?? undefined}
                                    onClick={() => setSheet('cancel')}
                                >
                                    <Ban />
                                    İptal
                                </Button>
                                {/* Modüllerin akış düğmeleri (ör. teklif: "Onaya gönder"). */}
                                <Slot name="service.actions" record={record} />
                                {stepButtons.map((step) => (
                                    <Button
                                        key={step.label}
                                        variant={
                                            step.primary ? 'default' : 'outline'
                                        }
                                        className={cn(
                                            step.primary &&
                                                'max-sm:order-first max-sm:col-span-2',
                                        )}
                                        disabled={
                                            statusProcessing ||
                                            step.transition?.blocked != null
                                        }
                                        title={
                                            step.transition?.blocked ??
                                            undefined
                                        }
                                        onClick={() =>
                                            step.transition?.fields
                                                ? setStepForm({
                                                      to: step.code,
                                                      title: step.label,
                                                      checks:
                                                          step.transition
                                                              .checks ?? [],
                                                  })
                                                : statusCode === 'open'
                                                  ? takeIn()
                                                  : moveTo(step.code)
                                        }
                                    >
                                        {statusProcessing ? (
                                            <Spinner />
                                        ) : (
                                            <step.icon />
                                        )}
                                        {step.label}
                                    </Button>
                                ))}
                                {statusCode === 'ready' && (
                                    <Button
                                        className="max-sm:order-first max-sm:col-span-2"
                                        disabled={closing.deliver !== null}
                                        title={closing.deliver ?? undefined}
                                        onClick={() => setSheet('deliver')}
                                    >
                                        <PackageCheck />
                                        Teslim et
                                    </Button>
                                )}
                            </>
                        )}
                    </div>
                }
            >
                <LinkTabs
                    items={tabs}
                    label="Servis kaydı"
                    className="border-b-0"
                />
            </PageHeader>

            <div className="flex flex-1 flex-col gap-5 px-4 pt-5 pb-6 md:gap-6 md:p-8">
                {children}
            </div>

            {sheet === 'deliver' && (
                <DeliverSheet
                    record={record}
                    methods={paymentMethods}
                    carriers={carriers}
                    onClose={() => setSheet(null)}
                />
            )}
            {stepForm && (
                <TransitionSheet
                    record={record}
                    to={stepForm.to}
                    title={stepForm.title}
                    checks={stepForm.checks}
                    onClose={() => setStepForm(null)}
                />
            )}
            {sheet === 'email' && (
                <EmailSheet record={record} onClose={() => setSheet(null)} />
            )}
            {sheet === 'cancel' && (
                <CancelSheet
                    recordId={record.id}
                    onClose={() => setSheet(null)}
                />
            )}
        </div>
    );
}
