import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    ArrowRight,
    ArrowRightLeft,
    Building2,
    Check,
    ClipboardCheck,
    MonitorSmartphone,
    Pencil,
    Plus,
    Printer,
    Save,
    ScanBarcode,
    Search,
    User,
    UserPlus,
    X,
} from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import type { FormEvent, KeyboardEvent, ReactNode } from 'react';
import { CustomFieldInputs } from '@/components/panel/custom-fields';
import { FormField, SelectInput } from '@/components/panel/form';
import { Page } from '@/components/panel/page';
import { AccessoryList } from '@/components/service/accessory-list';
import { CargoFields } from '@/components/service/cargo-fields';
import { FaultPicker } from '@/components/service/fault-picker';
import type { FaultOption } from '@/components/service/fault-picker';
import { PhotoPicker } from '@/components/service/photo-picker';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { FormExtensionSlot } from '@/lib/extensions';
import type { ExtensionValues } from '@/lib/extensions';
import { useQuickCatalog } from '@/lib/quick-catalog';
import { cn } from '@/lib/utils';
import { create, show, store } from '@/routes/panel/service';
import type {
    CarrierOption,
    CustomFieldDefinition,
    CustomFieldValues,
    CustomerType,
    Option,
} from '@/types';

type CustomerOption = {
    id: string;
    name: string;
    type: CustomerType;
    phone: string | null;
    email: string | null;
};

type EquipmentResult = {
    id: string;
    label: string;
    serial_no: string | null;
    category_id: string | null;
    /** Aranan seri no ile birebir aynı mı. */
    exact: boolean;
    customer: CustomerOption | null;
};

type Props = {
    equipmentResults: EquipmentResult[];
    /** Okutulan seri no serviste olan bir cihazınsa açık kaydı. */
    inService: { id: string; number: string } | null;
    /** Cihaz kartından gelindiyse seçili cihaz. */
    preselected: EquipmentResult | null;
    /** Üst çubuktaki "Seri no okut"tan gelindiyse okutulan seri no. */
    initialSerial: string | null;
    customerResults: CustomerOption[];
    selectedCustomer: CustomerOption | null;
    customerTypes: Option[];
    categories: Option[];
    brands: Option[];
    /** Aksesuar önerileri (sık kullanılanlar + önceki kayıtlar). */
    accessoryOptions: string[];
    /** Tanımlı arızalar (Servis Tanımları); cihazın kategorisine göre süzülür. */
    faultOptions: FaultOption[];
    /** Tanımlı hasarlar: cihazın kabuldeki hâli. */
    damageOptions: FaultOption[];
    /** Özel alanlar: servis kaydının, yeni cihazın ve yeni müşterinin. */
    customFields: {
        service: CustomFieldDefinition[];
        equipment: CustomFieldDefinition[];
        customer: CustomFieldDefinition[];
    };
    /** Kargoyla gelen cihazda seçilen firmalar (Tanımlamalar → Kargo Firmaları). */
    carriers: CarrierOption[];
    /** Modüllerin kabul alanlarına verisi (`service.intake.values`): anahtar = modül. */
    intakeExtensions: Record<string, unknown>;
};

type IntakeForm = {
    account_id: string;
    customer: {
        type: CustomerType;
        name: string;
        phone: string;
        email: string;
        // Kurumsal yeni müşteri: unvan, vergi no ve cihazı getiren yetkili.
        legal_name: string;
        tax_number: string;
        contact_name: string;
        contact_position: string;
        contact_phone: string;
    };
    equipment_id: string;
    equipment: {
        equipment_category_id: string;
        equipment_brand_id: string;
        model: string;
        serial_no: string;
    };
    complaint: string;
    /** Seçilen tanımlı arızalar (ad listesi). */
    faults: string[];
    /** Kabuldeki hasarlar (ad listesi). */
    damages: string[];
    /** Cihazı müşteri dışında biri getirdiyse künyesi. */
    dropoff_name: string;
    dropoff_phone: string;
    dropoff_relation: string;
    /** Cihaz kargoyla geldiyse: firma ve takip no (isteğe bağlı). */
    arrived_by_cargo: boolean;
    arrival_carrier_id: string;
    arrival_tracking_number: string;
    /** Özel alanlar; yeni cihaz / müşteri alanları gönderilirken onların içine konur. */
    custom_fields: CustomFieldValues;
    equipment_custom_fields: CustomFieldValues;
    customer_custom_fields: CustomFieldValues;
    accessories: string[];
    intake_note: string;
    /** Modüllerin kabul alanları (`service.intake.fields` yuvası). */
    extensions: ExtensionValues;
};

type StepNumber = 1 | 2 | 3;

const STEPS: { number: StepNumber; title: string; hint: string }[] = [
    {
        number: 1,
        title: 'Cihaz',
        hint: 'Seri numarasını okutun ya da yazın. Kayıtlı değilse yeni cihaz olarak ekleyin.',
    },
    {
        number: 2,
        title: 'Müşteri',
        hint: 'Kayıtlı müşteriyi arayın ya da yeni müşteri ekleyin.',
    },
    {
        number: 3,
        title: 'Arıza',
        hint: 'Tanımlı arızalardan seçin ya da müşterinin anlattığını yazın; cihazla bırakılanları ekleyin.',
    },
];

const emptyCustomer = {
    type: 'individual' as CustomerType,
    name: '',
    phone: '',
    email: '',
    legal_name: '',
    tax_number: '',
    contact_name: '',
    contact_position: '',
    contact_phone: '',
};
const emptyEquipment = {
    equipment_category_id: '',
    equipment_brand_id: '',
    model: '',
    serial_no: '',
};

/** Hata alanının hangi adımda olduğu. */
function stepOf(field: string): StepNumber {
    if (field.startsWith('equipment')) {
        return 1;
    }

    if (field.startsWith('customer') || field === 'account_id') {
        return 2;
    }

    return 3;
}

/** Üç parçalı ilerleme: her adımın üstünde bir çubuk, altında adı. */
function Stepper({
    current,
    done,
    onSelect,
}: {
    current: StepNumber;
    done: Record<StepNumber, boolean>;
    onSelect: (step: StepNumber) => void;
}) {
    return (
        <ol className="grid grid-cols-3 gap-2 sm:gap-3">
            {STEPS.map((step, index) => {
                const reachable =
                    step.number <= current ||
                    STEPS.slice(0, index).every((s) => done[s.number]);
                const isCurrent = current === step.number;
                const isDone = done[step.number] && !isCurrent;

                return (
                    <li key={step.number}>
                        <button
                            type="button"
                            disabled={!reachable}
                            onClick={() => onSelect(step.number)}
                            aria-current={isCurrent ? 'step' : undefined}
                            className="flex w-full flex-col gap-2 text-left disabled:cursor-not-allowed"
                        >
                            <span
                                className={cn(
                                    'h-1.5 w-full rounded-full bg-muted',
                                    isCurrent && 'bg-primary',
                                    isDone && 'bg-primary/40',
                                )}
                            />
                            <span
                                className={cn(
                                    'flex items-center gap-1.5 text-sm',
                                    isCurrent
                                        ? 'font-semibold text-foreground'
                                        : 'text-muted-foreground',
                                )}
                            >
                                {isDone ? (
                                    <Check className="size-4 text-primary" />
                                ) : (
                                    <span className="tabular-nums">
                                        {step.number}.
                                    </span>
                                )}
                                {step.title}
                            </span>
                        </button>
                    </li>
                );
            })}
        </ol>
    );
}

/** Masaüstünde sağdaki özet satırı: doluysa değer, değilse soluk yer tutucu. */
function AsideRow({
    icon,
    title,
    onClick,
    children,
}: {
    icon: ReactNode;
    title: string;
    onClick?: () => void;
    children: ReactNode;
}) {
    return (
        <button
            type="button"
            onClick={onClick}
            disabled={!onClick}
            className="flex w-full items-start gap-3 px-4 py-3 text-left transition-colors enabled:hover:bg-muted/60"
        >
            <span className="mt-0.5 text-muted-foreground [&_svg]:size-4">
                {icon}
            </span>
            <span className="min-w-0 flex-1">
                <span className="block text-xs text-muted-foreground">
                    {title}
                </span>
                <span className="mt-0.5 block text-sm">{children}</span>
            </span>
        </button>
    );
}

function CustomerLine({ customer }: { customer: CustomerOption }) {
    return (
        <div className="flex min-w-0 items-center gap-3">
            {customer.type === 'corporate' ? (
                <Building2 className="size-5 shrink-0 text-muted-foreground" />
            ) : (
                <User className="size-5 shrink-0 text-muted-foreground" />
            )}
            <div className="min-w-0">
                <div className="truncate font-medium">{customer.name}</div>
                <div className="truncate text-xs text-muted-foreground tabular-nums">
                    {[customer.phone, customer.email]
                        .filter(Boolean)
                        .join(' · ') || '-'}
                </div>
            </div>
        </div>
    );
}

function EquipmentLine({
    label,
    serial,
}: {
    label: string;
    serial: string | null;
}) {
    return (
        <div className="flex min-w-0 items-center gap-3">
            <MonitorSmartphone className="size-5 shrink-0 text-muted-foreground" />
            <div className="min-w-0">
                <div className="truncate font-medium">{label || '-'}</div>
                <div className="font-mono text-xs text-muted-foreground uppercase">
                    {serial || 'Seri no yok'}
                </div>
            </div>
        </div>
    );
}

function SummaryRow({
    title,
    onEdit,
    children,
}: {
    title: string;
    onEdit: () => void;
    children: ReactNode;
}) {
    return (
        <div className="flex items-center justify-between gap-3 p-3">
            <div className="min-w-0">
                <div className="mb-1 text-xs text-muted-foreground">
                    {title}
                </div>
                {children}
            </div>
            <Button type="button" variant="ghost" size="sm" onClick={onEdit}>
                <Pencil />
                Değiştir
            </Button>
        </div>
    );
}

export default function ServiceCreate(props: Props) {
    return <IntakeWizard {...props} />;
}

function IntakeWizard({
    equipmentResults,
    inService,
    preselected,
    initialSerial,
    customerResults,
    selectedCustomer,
    customerTypes,
    categories,
    brands,
    accessoryOptions,
    faultOptions,
    damageOptions,
    customFields,
    intakeExtensions,
    carriers,
}: Props) {
    // Okutulan seri noyla gelindiyse: tam eşleşen cihaz seçili başlar; hiç
    // sonuç yoksa (ve cihaz serviste değilse) yeni cihaz formu açık başlar.
    const scanned = initialSerial ?? '';
    const scannedMatch =
        scanned !== ''
            ? (equipmentResults.find((item) => item.exact) ?? null)
            : null;
    const scannedNew =
        scanned !== '' &&
        scannedMatch === null &&
        equipmentResults.length === 0 &&
        inService === null;
    const initialFound = preselected ?? scannedMatch;

    const [step, setStep] = useState<StepNumber>(
        initialFound === null ? 1 : initialFound.customer ? 3 : 2,
    );

    const [serial, setSerial] = useState(scanned);
    const [searchingSerial, setSearchingSerial] = useState(false);
    // Seri no ile bulunan kayıtlı cihaz (müşterisi cihazdan gelir).
    const [found, setFound] = useState<EquipmentResult | null>(initialFound);
    const [newEquipment, setNewEquipment] = useState(scannedNew);
    // Kategori / marka listede yoksa formdan çıkmadan eklenir.
    const quickCreate = useQuickCatalog({
        brand: 'brands',
        category: 'categories',
    });

    const [term, setTerm] = useState('');
    const [searchingCustomer, setSearchingCustomer] = useState(false);
    const [customer, setCustomer] = useState<CustomerOption | null>(
        selectedCustomer,
    );
    const [newCustomer, setNewCustomer] = useState(false);
    // Kayıtlı cihaz el değiştirdi: yeni sahibi seçilir (devir).
    const [transfer, setTransfer] = useState(false);
    // Cihazı müşteri dışında biri getirdi.
    const [otherDropoff, setOtherDropoff] = useState(false);

    const serialTouched = useRef(false);
    const termTouched = useRef(false);

    const form = useForm<IntakeForm>({
        account_id: '',
        customer: emptyCustomer,
        equipment_id: '',
        equipment: scannedNew
            ? { ...emptyEquipment, serial_no: scanned }
            : emptyEquipment,
        complaint: '',
        faults: [],
        damages: [],
        dropoff_name: '',
        dropoff_phone: '',
        dropoff_relation: '',
        arrived_by_cargo: false,
        arrival_carrier_id: '',
        arrival_tracking_number: '',
        custom_fields: {},
        equipment_custom_fields: {},
        customer_custom_fields: {},
        accessories: [],
        intake_note: '',
        extensions: {},
    });
    // Kabulde çekilen fotoğraflar kayıtla birlikte gönderilir.
    const [photos, setPhotos] = useState<File[]>([]);

    // Seri no araması: yazmayı (ya da okutmayı) bitirince sonuçlar istenir.
    useEffect(() => {
        if (!serialTouched.current) {
            return;
        }

        const timer = window.setTimeout(() => {
            router.reload({
                only: ['equipmentResults', 'inService'],
                data: { serial: serial.trim() || undefined },
                onStart: () => setSearchingSerial(true),
                onFinish: () => setSearchingSerial(false),
            });
        }, 250);

        return () => window.clearTimeout(timer);
    }, [serial]);

    // Yeni cihazda müşteri araması.
    useEffect(() => {
        if (!termTouched.current) {
            return;
        }

        const timer = window.setTimeout(() => {
            router.reload({
                only: ['customerResults'],
                data: { customer_q: term.trim() || undefined },
                onStart: () => setSearchingCustomer(true),
                onFinish: () => setSearchingCustomer(false),
            });
        }, 300);

        return () => window.clearTimeout(timer);
    }, [term]);

    const exact = equipmentResults.find((item) => item.exact) ?? null;
    const errors = form.errors as Record<string, string | undefined>;
    const equipmentData = form.data.equipment;

    const newEquipmentFilled =
        equipmentData.equipment_category_id !== '' ||
        equipmentData.equipment_brand_id !== '' ||
        equipmentData.model.trim() !== '' ||
        equipmentData.serial_no.trim() !== '';

    const done: Record<StepNumber, boolean> = {
        1: found !== null || (newEquipment && newEquipmentFilled),
        2:
            found !== null && !transfer
                ? found.customer !== null
                : newCustomer
                  ? form.data.customer.name.trim() !== ''
                  : customer !== null,
        3: form.data.complaint.trim() !== '' || form.data.faults.length > 0,
    };

    const chooseEquipment = (item: EquipmentResult) => {
        setFound(item);
        setNewEquipment(false);
        setTransfer(false);
        form.clearErrors();
        // Müşteri cihazdan gelir: doğrudan arıza adımına geçilir.
        setStep(item.customer ? 3 : 2);
    };

    const startNewEquipment = () => {
        setFound(null);
        setNewEquipment(true);
        form.setData('equipment', {
            ...emptyEquipment,
            serial_no: serial.trim(),
        });
    };

    const resetEquipment = () => {
        setFound(null);
        setNewEquipment(false);
        setTransfer(false);
        setSerial('');
        serialTouched.current = true;
        form.clearErrors();
        setStep(1);
    };

    // Barkod okuyucu seri noyu yazıp Enter gönderir: birebir eşleşen
    // cihaz varsa seçilir, yoksa yeni cihaz formu açılır.
    const onSerialKeyDown = (event: KeyboardEvent<HTMLInputElement>) => {
        if (event.key !== 'Enter') {
            return;
        }

        event.preventDefault();

        if (searchingSerial || serial.trim() === '') {
            return;
        }

        if (exact) {
            chooseEquipment(exact);
        } else if (equipmentResults.length === 0 && !inService) {
            startNewEquipment();
        }
    };

    const chooseCustomer = (option: CustomerOption) => {
        setCustomer(option);
        setNewCustomer(false);
        setTerm('');
        setStep(3);
    };

    const startNewCustomer = () => {
        setCustomer(null);
        setNewCustomer(true);
        form.setData('customer', { ...emptyCustomer, name: term });
    };

    // Kayıtlı sahibi olan cihazda müşteri adımı atlanır (devir seçilmedikçe).
    const ownerKnown = found?.customer != null && !transfer;

    const next = () => {
        if (step === 1 && done[1]) {
            setStep(ownerKnown ? 3 : 2);
        } else if (step === 2 && done[2]) {
            setStep(3);
        }
    };

    const back = () => {
        if (step === 3) {
            setStep(2);
        } else if (step === 2) {
            setStep(1);
        }
    };

    /**
     * Kaydet: kayıt açılır, Servisler sayfası gelir. Kaydet ve yazdır: aynısı,
     * ayrıca kayıt fişi yeni sekmede açılır. Sekme tıklama anında açılır
     * (açılır pencere engelleyicisi sonradan açılanı durdurur), adres kayıt
     * açılınca yüklenir.
     */
    const save = (print: boolean) => {
        const tab = print ? window.open('about:blank', '_blank') : null;

        form.transform((data) =>
            found
                ? {
                      equipment_id: found.id,
                      ...(transfer
                          ? {
                                transfer: 1,
                                account_id: newCustomer
                                    ? null
                                    : (customer?.id ?? null),
                                ...(newCustomer
                                    ? {
                                          customer: {
                                              ...data.customer,
                                              custom_fields:
                                                  data.customer_custom_fields,
                                          },
                                      }
                                    : {}),
                            }
                          : {}),
                      custom_fields: data.custom_fields,
                      complaint: data.complaint,
                      faults: data.faults,
                      damages: data.damages,
                      ...(otherDropoff && !data.arrived_by_cargo
                          ? {
                                dropoff_name: data.dropoff_name || null,
                                dropoff_phone: data.dropoff_phone || null,
                                dropoff_relation: data.dropoff_relation || null,
                            }
                          : {}),
                      ...(data.arrived_by_cargo
                          ? {
                                arrived_by_cargo: 1,
                                arrival_carrier_id:
                                    data.arrival_carrier_id || null,
                                arrival_tracking_number:
                                    data.arrival_tracking_number || null,
                            }
                          : {}),
                      accessories: data.accessories,
                      intake_note: data.intake_note || null,
                      photos,
                      extensions: data.extensions,
                      print: print ? 1 : 0,
                  }
                : {
                      equipment: {
                          ...data.equipment,
                          custom_fields: data.equipment_custom_fields,
                      },
                      account_id: newCustomer ? null : (customer?.id ?? null),
                      // Kayıtlı müşteride anahtar hiç gönderilmez (FormData boş dize yapar).
                      ...(newCustomer
                          ? {
                                customer: {
                                    ...data.customer,
                                    custom_fields: data.customer_custom_fields,
                                },
                            }
                          : {}),
                      custom_fields: data.custom_fields,
                      complaint: data.complaint,
                      faults: data.faults,
                      damages: data.damages,
                      ...(otherDropoff && !data.arrived_by_cargo
                          ? {
                                dropoff_name: data.dropoff_name || null,
                                dropoff_phone: data.dropoff_phone || null,
                                dropoff_relation: data.dropoff_relation || null,
                            }
                          : {}),
                      ...(data.arrived_by_cargo
                          ? {
                                arrived_by_cargo: 1,
                                arrival_carrier_id:
                                    data.arrival_carrier_id || null,
                                arrival_tracking_number:
                                    data.arrival_tracking_number || null,
                            }
                          : {}),
                      accessories: data.accessories,
                      intake_note: data.intake_note || null,
                      photos,
                      extensions: data.extensions,
                      print: print ? 1 : 0,
                  },
        );
        form.post(store().url, {
            preserveScroll: true,
            // Fotoğraflı ya da fotoğrafsız aynı biçim: modül alanları her zaman
            // aynı tiplerle (metin) gelir.
            forceFormData: true,
            onSuccess: (page) => {
                const receipt = (page.flash as { receipt?: string } | undefined)
                    ?.receipt;

                if (tab && receipt) {
                    tab.location.href = receipt;
                } else {
                    tab?.close();
                }
            },
            // Hata hangi adımdaysa oraya dönülür.
            onError: (fields) => {
                tab?.close();
                const first = Object.keys(fields)[0];

                if (first) {
                    setStep(stepOf(first));
                }
            },
        });
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();

        // Ara adımlarda Enter bir sonraki adıma geçirir; son adımda Kaydet.
        if (step !== 3) {
            next();

            return;
        }

        save(false);
    };

    const setEquipmentField = (
        key: keyof IntakeForm['equipment'],
        value: string,
    ) => form.setData('equipment', { ...form.data.equipment, [key]: value });

    const setCustomerField = (
        key: keyof IntakeForm['customer'],
        value: string,
    ) => form.setData('customer', { ...form.data.customer, [key]: value });

    const corporateCustomer = form.data.customer.type === 'corporate';

    const optionLabel = (options: Option[], value: string) =>
        options.find((option) => option.value === value)?.label ?? '';

    const newEquipmentLabel = [
        optionLabel(brands, equipmentData.equipment_brand_id),
        equipmentData.model.trim(),
        optionLabel(categories, equipmentData.equipment_category_id),
    ]
        .filter(Boolean)
        .join(' · ');

    const summaryCustomer: CustomerOption | null = ownerKnown
        ? (found?.customer ?? null)
        : newCustomer
          ? {
                id: '',
                name: form.data.customer.name,
                type: form.data.customer.type,
                phone: form.data.customer.phone || null,
                email: form.data.customer.email || null,
            }
          : customer;

    const equipmentStep = found ? (
        <div className="flex flex-col gap-3">
            <div className="flex items-center justify-between gap-3 rounded-lg border bg-muted/40 p-3">
                <EquipmentLine label={found.label} serial={found.serial_no} />
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    onClick={resetEquipment}
                >
                    <X />
                    Değiştir
                </Button>
            </div>
        </div>
    ) : newEquipment ? (
        <div className="grid gap-4 md:grid-cols-2">
            <FormField
                label="Seri no"
                htmlFor="serial_no"
                error={errors['equipment.serial_no']}
                hint="Seri numarası yoksa boş bırakın."
            >
                <Input
                    id="serial_no"
                    value={equipmentData.serial_no}
                    onChange={(event) =>
                        setEquipmentField('serial_no', event.target.value)
                    }
                    className="font-mono uppercase"
                />
            </FormField>
            <FormField
                label="Kategori"
                error={errors['equipment.equipment_category_id']}
            >
                <SelectInput
                    value={equipmentData.equipment_category_id}
                    onChange={(value) =>
                        setEquipmentField('equipment_category_id', value)
                    }
                    options={categories}
                    placeholder="Seçin"
                    onCreate={quickCreate.category}
                />
            </FormField>
            <FormField
                label="Marka"
                error={errors['equipment.equipment_brand_id']}
            >
                <SelectInput
                    value={equipmentData.equipment_brand_id}
                    onChange={(value) =>
                        setEquipmentField('equipment_brand_id', value)
                    }
                    options={brands}
                    placeholder="Seçin"
                    onCreate={quickCreate.brand}
                />
            </FormField>
            <FormField
                label="Model"
                htmlFor="model"
                error={errors['equipment.model']}
            >
                <Input
                    id="model"
                    value={equipmentData.model}
                    onChange={(event) =>
                        setEquipmentField('model', event.target.value)
                    }
                    autoFocus
                />
            </FormField>
            <CustomFieldInputs
                fields={customFields.equipment}
                values={form.data.equipment_custom_fields}
                onChange={(next) =>
                    form.setData('equipment_custom_fields', next)
                }
                errors={errors}
                categoryId={equipmentData.equipment_category_id}
                prefix="equipment.custom_fields"
                className="md:col-span-2"
            />
            {/* Modül alanları (ör. model kataloğundan öneri). */}
            <div className="md:col-span-2">
                <FormExtensionSlot
                    name="service.intake.equipment"
                    values={form.data.extensions}
                    onChange={(next) => form.setData('extensions', next)}
                    errors={form.errors}
                    fields={equipmentData}
                    setField={(key, value) =>
                        setEquipmentField(
                            key as keyof IntakeForm['equipment'],
                            value,
                        )
                    }
                />
            </div>
            <div className="md:col-span-2">
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    onClick={resetEquipment}
                >
                    <Search />
                    Seri no ile kayıtlı cihaz ara
                </Button>
            </div>
        </div>
    ) : (
        <div className="flex flex-col gap-3">
            <div className="flex flex-col gap-2 sm:flex-row">
                <div className="relative min-w-0 flex-1">
                    <ScanBarcode className="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-muted-foreground" />
                    <Input
                        value={serial}
                        onChange={(event) => {
                            serialTouched.current = true;
                            setSerial(event.target.value);
                        }}
                        onKeyDown={onSerialKeyDown}
                        placeholder="Seri numarasını okutun ya da yazın"
                        className="h-13 pl-12 font-mono text-lg uppercase placeholder:font-sans placeholder:text-base placeholder:normal-case md:text-lg"
                        autoFocus
                    />
                    {searchingSerial && (
                        <Spinner className="absolute top-1/2 right-3 -translate-y-1/2" />
                    )}
                </div>
                <Button
                    type="button"
                    variant="outline"
                    className="h-13"
                    onClick={startNewEquipment}
                >
                    <Plus />
                    Yeni cihaz
                </Button>
            </div>

            {serial.trim() === '' && (
                <p className="text-sm text-muted-foreground">
                    Barkod okuyucu Enter&apos;a bastığında kayıtlı cihaz
                    kendiliğinden seçilir; kayıt yoksa yeni cihaz formu açılır.
                </p>
            )}

            {serial.trim() !== '' && equipmentResults.length > 0 && (
                <ul className="divide-y overflow-hidden rounded-lg border bg-card">
                    {equipmentResults.map((item) => (
                        <li key={item.id}>
                            <button
                                type="button"
                                onClick={() => chooseEquipment(item)}
                                className={cn(
                                    'flex w-full flex-wrap items-center gap-x-4 gap-y-1 px-4 py-3 text-left hover:bg-muted/60',
                                    item.exact && 'bg-primary/5',
                                )}
                            >
                                <span className="font-mono text-sm font-medium">
                                    {item.serial_no}
                                </span>
                                <span className="text-sm">{item.label}</span>
                                <span className="text-sm text-muted-foreground">
                                    {item.customer?.name ?? ''}
                                    {item.customer?.phone
                                        ? ` · ${item.customer.phone}`
                                        : ''}
                                </span>
                            </button>
                        </li>
                    ))}
                </ul>
            )}

            {serial.trim() !== '' && !searchingSerial && inService && (
                <p className="flex flex-wrap items-center gap-x-2 gap-y-1 rounded-lg bg-amber-50 p-3 text-sm text-amber-800 dark:bg-amber-950 dark:text-amber-300">
                    <span className="font-mono font-medium uppercase">
                        {serial.trim()}
                    </span>
                    seri numaralı cihaz zaten serviste, yeni kayıt açılamaz.
                    <Link
                        href={show(inService.id)}
                        className="font-medium underline underline-offset-4"
                    >
                        {inService.number}
                    </Link>
                </p>
            )}

            {serial.trim() !== '' &&
                !searchingSerial &&
                !exact &&
                !inService && (
                    <div className="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-dashed p-3">
                        <p className="text-sm text-muted-foreground">
                            <span className="font-mono font-medium text-foreground uppercase">
                                {serial.trim()}
                            </span>{' '}
                            seri numaralı kayıtlı cihaz yok.
                        </p>
                        <Button
                            type="button"
                            size="sm"
                            onClick={startNewEquipment}
                        >
                            <Plus />
                            Yeni cihaz olarak ekle
                        </Button>
                    </div>
                )}

            {errors.equipment_id && (
                <p className="text-sm text-destructive">
                    {errors.equipment_id}
                </p>
            )}
        </div>
    );

    // Kayıtlı cihazın sahibi; "Cihaz el değiştirdi" ile yeni sahip seçilir.
    const ownerCard = found?.customer ? (
        <div className="flex flex-col gap-2">
            <div className="flex flex-wrap items-center justify-between gap-3 rounded-lg border bg-muted/40 p-3">
                <CustomerLine customer={found.customer} />
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    onClick={() => {
                        setTransfer(true);
                        setCustomer(null);
                        setNewCustomer(false);
                    }}
                >
                    <ArrowRightLeft />
                    Cihaz el değiştirdi
                </Button>
            </div>
            <p className="text-xs text-muted-foreground">
                Cihazın kayıtlı olduğu müşteri. Cihaz başkasına geçtiyse yeni
                sahibini seçin; eski servis kayıtları önceki sahipte kalır.
            </p>
        </div>
    ) : null;

    const transferNote =
        found && transfer ? (
            <div className="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm dark:border-amber-800 dark:bg-amber-950/40">
                <span>
                    <span className="font-medium">Devir:</span> cihaz{' '}
                    {found.customer
                        ? `${found.customer.name} adına kayıtlı; `
                        : ''}
                    kayıtla birlikte yeni sahibine geçer.
                </span>
                {found.customer && (
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        onClick={() => {
                            setTransfer(false);
                            setCustomer(null);
                            setNewCustomer(false);
                        }}
                    >
                        <X />
                        Vazgeç
                    </Button>
                )}
            </div>
        ) : null;

    const customerStep = ownerKnown ? (
        ownerCard
    ) : found && !found.customer && !transfer ? (
        <div className="flex flex-col gap-2">
            <p className="text-sm text-destructive">
                Cihazın müşteri kaydı bulunamadı.
            </p>
            <Button
                type="button"
                variant="outline"
                size="sm"
                className="self-start"
                onClick={() => setTransfer(true)}
            >
                <UserPlus />
                Sahibini seçin
            </Button>
        </div>
    ) : customer && !newCustomer ? (
        <div className="flex items-center justify-between gap-3 rounded-lg border bg-muted/40 p-3">
            <CustomerLine customer={customer} />
            <Button
                type="button"
                variant="ghost"
                size="sm"
                onClick={() => setCustomer(null)}
            >
                <X />
                Değiştir
            </Button>
        </div>
    ) : newCustomer ? (
        <div className="grid gap-4 md:grid-cols-2">
            <div
                role="radiogroup"
                aria-label="Müşteri türü"
                className="grid grid-cols-2 gap-2 md:col-span-2"
            >
                {customerTypes.map((option) => {
                    const active = form.data.customer.type === option.value;
                    const Icon =
                        option.value === 'corporate' ? Building2 : User;

                    return (
                        <button
                            key={option.value}
                            type="button"
                            role="radio"
                            aria-checked={active}
                            onClick={() =>
                                setCustomerField('type', String(option.value))
                            }
                            className={cn(
                                'flex items-center justify-center gap-2 rounded-lg border px-3 py-2.5 text-sm font-medium transition-colors',
                                active
                                    ? 'border-primary bg-primary/5 text-primary ring-1 ring-primary'
                                    : 'text-muted-foreground hover:bg-accent/60 hover:text-foreground',
                            )}
                        >
                            <Icon className="size-4" />
                            {option.label}
                        </button>
                    );
                })}
            </div>
            <FormField
                label={corporateCustomer ? 'Firma adı' : 'Ad soyad'}
                htmlFor="customer_name"
                error={errors['customer.name']}
                hint={
                    corporateCustomer
                        ? 'Kısa ad; listelerde ve fişte bu yazar.'
                        : undefined
                }
                required
            >
                <Input
                    id="customer_name"
                    value={form.data.customer.name}
                    onChange={(event) =>
                        setCustomerField('name', event.target.value)
                    }
                    autoFocus
                />
            </FormField>
            {corporateCustomer && (
                <FormField
                    label="Ticari unvan"
                    htmlFor="customer_legal_name"
                    error={errors['customer.legal_name']}
                >
                    <Input
                        id="customer_legal_name"
                        value={form.data.customer.legal_name}
                        onChange={(event) =>
                            setCustomerField('legal_name', event.target.value)
                        }
                        placeholder="Örn. Tura Bilişim Ltd. Şti."
                    />
                </FormField>
            )}
            {corporateCustomer && (
                <FormField
                    label="Vergi numarası"
                    htmlFor="customer_tax_number"
                    error={errors['customer.tax_number']}
                >
                    <Input
                        id="customer_tax_number"
                        inputMode="numeric"
                        maxLength={10}
                        value={form.data.customer.tax_number}
                        onChange={(event) =>
                            setCustomerField(
                                'tax_number',
                                event.target.value.replace(/\D/g, ''),
                            )
                        }
                    />
                </FormField>
            )}
            <FormField
                label={corporateCustomer ? 'Firma telefonu' : 'Telefon'}
                htmlFor="customer_phone"
                error={errors['customer.phone']}
            >
                <Input
                    id="customer_phone"
                    type="tel"
                    inputMode="tel"
                    value={form.data.customer.phone}
                    onChange={(event) =>
                        setCustomerField('phone', event.target.value)
                    }
                />
            </FormField>
            <FormField
                label="E-posta"
                htmlFor="customer_email"
                error={errors['customer.email']}
            >
                <Input
                    id="customer_email"
                    type="email"
                    value={form.data.customer.email}
                    onChange={(event) =>
                        setCustomerField('email', event.target.value)
                    }
                />
            </FormField>
            {corporateCustomer && (
                <div className="grid gap-4 border-t pt-4 md:col-span-2 md:grid-cols-3">
                    <p className="text-sm font-medium md:col-span-3">
                        Cihazı getiren yetkili{' '}
                        <span className="font-normal text-muted-foreground">
                            (isteğe bağlı)
                        </span>
                    </p>
                    <FormField
                        label="Ad soyad"
                        htmlFor="customer_contact_name"
                        error={errors['customer.contact_name']}
                    >
                        <Input
                            id="customer_contact_name"
                            value={form.data.customer.contact_name}
                            onChange={(event) =>
                                setCustomerField(
                                    'contact_name',
                                    event.target.value,
                                )
                            }
                        />
                    </FormField>
                    <FormField
                        label="Görevi"
                        htmlFor="customer_contact_position"
                        error={errors['customer.contact_position']}
                    >
                        <Input
                            id="customer_contact_position"
                            value={form.data.customer.contact_position}
                            onChange={(event) =>
                                setCustomerField(
                                    'contact_position',
                                    event.target.value,
                                )
                            }
                        />
                    </FormField>
                    <FormField
                        label="Telefon"
                        htmlFor="customer_contact_phone"
                        error={errors['customer.contact_phone']}
                    >
                        <Input
                            id="customer_contact_phone"
                            type="tel"
                            inputMode="tel"
                            value={form.data.customer.contact_phone}
                            onChange={(event) =>
                                setCustomerField(
                                    'contact_phone',
                                    event.target.value,
                                )
                            }
                        />
                    </FormField>
                </div>
            )}
            <CustomFieldInputs
                fields={customFields.customer}
                values={form.data.customer_custom_fields}
                onChange={(next) =>
                    form.setData('customer_custom_fields', next)
                }
                errors={errors}
                prefix="customer.custom_fields"
                className="md:col-span-2"
            />
            <div className="md:col-span-2">
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    onClick={() => setNewCustomer(false)}
                >
                    <Search />
                    Kayıtlı müşteri ara
                </Button>
            </div>
        </div>
    ) : (
        <div className="flex flex-col gap-3">
            <div className="flex flex-col gap-2 sm:flex-row">
                <div className="relative min-w-0 flex-1">
                    <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                    <Input
                        value={term}
                        onChange={(event) => {
                            termTouched.current = true;
                            setTerm(event.target.value);
                        }}
                        placeholder="Ad, telefon, e-posta ya da vergi no"
                        className="pl-9"
                        autoFocus
                    />
                    {searchingCustomer && (
                        <Spinner className="absolute top-1/2 right-3 -translate-y-1/2" />
                    )}
                </div>
                <Button
                    type="button"
                    variant="outline"
                    onClick={startNewCustomer}
                >
                    <UserPlus />
                    Yeni müşteri
                </Button>
            </div>
            {term.trim() !== '' && customerResults.length > 0 && (
                <ul className="divide-y overflow-hidden rounded-lg border bg-card">
                    {customerResults.map((option) => (
                        <li key={option.id}>
                            <button
                                type="button"
                                onClick={() => chooseCustomer(option)}
                                className="w-full px-4 py-3 text-left hover:bg-muted/60"
                            >
                                <CustomerLine customer={option} />
                            </button>
                        </li>
                    ))}
                </ul>
            )}
            {term.trim() !== '' &&
                !searchingCustomer &&
                customerResults.length === 0 && (
                    <p className="text-sm text-muted-foreground">
                        Kayıtlı müşteri bulunamadı. &quot;Yeni müşteri&quot; ile
                        ekleyin.
                    </p>
                )}
            {(errors.account_id ?? errors.customer) && (
                <p className="text-sm text-destructive">
                    {errors.account_id ?? errors.customer}
                </p>
            )}
        </div>
    );

    const intakeStep = (
        <div className="flex flex-col gap-5">
            <div className="divide-y rounded-lg border lg:hidden">
                <SummaryRow title="Cihaz" onEdit={() => setStep(1)}>
                    <EquipmentLine
                        label={found ? found.label : newEquipmentLabel}
                        serial={
                            found ? found.serial_no : equipmentData.serial_no
                        }
                    />
                </SummaryRow>
                {summaryCustomer && (
                    <SummaryRow title="Müşteri" onEdit={() => setStep(2)}>
                        <CustomerLine customer={summaryCustomer} />
                    </SummaryRow>
                )}
            </div>

            <div className="grid gap-4 md:grid-cols-2">
                <FormField
                    label="Tanımlı arızalar"
                    error={
                        errors.faults ??
                        Object.entries(errors).find(([key]) =>
                            key.startsWith('faults.'),
                        )?.[1]
                    }
                    hint="Dokunarak seçin; fişte ve takip sayfasında görünür."
                    className="md:col-span-2"
                >
                    <FaultPicker
                        value={form.data.faults}
                        onChange={(next) => form.setData('faults', next)}
                        options={faultOptions}
                        categoryId={
                            found
                                ? found.category_id
                                : equipmentData.equipment_category_id
                        }
                    />
                </FormField>
                <FormField
                    label="Müşterinin anlatımı"
                    htmlFor="complaint"
                    error={errors.complaint}
                    required={form.data.faults.length === 0}
                    className="md:col-span-2"
                >
                    <Textarea
                        id="complaint"
                        rows={3}
                        value={form.data.complaint}
                        onChange={(event) =>
                            form.setData('complaint', event.target.value)
                        }
                        placeholder="Müşterinin anlattığı sorun"
                        autoFocus
                    />
                </FormField>
                <FormField
                    label="Aksesuarlar"
                    error={
                        errors.accessories ??
                        Object.entries(errors).find(([key]) =>
                            key.startsWith('accessories.'),
                        )?.[1]
                    }
                    hint="Cihazla birlikte bırakılanlar. Fişe basılır."
                    className="md:col-span-2"
                >
                    <AccessoryList
                        value={form.data.accessories}
                        onChange={(next) => form.setData('accessories', next)}
                        options={accessoryOptions}
                    />
                </FormField>
                <FormField
                    label="Cihazın hâli (hasarlar)"
                    error={
                        errors.damages ??
                        Object.entries(errors).find(([key]) =>
                            key.startsWith('damages.'),
                        )?.[1]
                    }
                    hint="Kabulde görülen hasarları işaretleyin; fişe basılır."
                    className="md:col-span-2"
                >
                    <FaultPicker
                        value={form.data.damages}
                        onChange={(next) => form.setData('damages', next)}
                        options={damageOptions}
                        categoryId={
                            found
                                ? found.category_id
                                : equipmentData.equipment_category_id
                        }
                        emptyText="Tanımlı hasar yok. Servis Tanımları → Tanımlı Hasarlar'dan ekleyebilirsiniz; ayrıntıyı kayıt notuna yazın."
                    />
                </FormField>
                <div className="flex flex-col gap-3 md:col-span-2">
                    <label className="flex cursor-pointer items-center gap-2.5 text-sm">
                        <Checkbox
                            checked={form.data.arrived_by_cargo}
                            onCheckedChange={(value) =>
                                form.setData('arrived_by_cargo', value === true)
                            }
                        />
                        Cihaz kargoyla geldi
                    </label>
                    {form.data.arrived_by_cargo && (
                        <CargoFields
                            idPrefix="arrival"
                            carriers={carriers}
                            carrierId={form.data.arrival_carrier_id}
                            trackingNumber={form.data.arrival_tracking_number}
                            onCarrierChange={(value) =>
                                form.setData('arrival_carrier_id', value)
                            }
                            onTrackingNumberChange={(value) =>
                                form.setData('arrival_tracking_number', value)
                            }
                            errors={{
                                carrier: errors.arrival_carrier_id,
                                tracking_number: errors.arrival_tracking_number,
                            }}
                        />
                    )}
                    {!form.data.arrived_by_cargo && (
                        <label className="flex cursor-pointer items-center gap-2.5 text-sm">
                            <Checkbox
                                checked={otherDropoff}
                                onCheckedChange={(value) =>
                                    setOtherDropoff(value === true)
                                }
                            />
                            Cihazı müşteri dışında biri getirdi
                        </label>
                    )}
                    {otherDropoff && !form.data.arrived_by_cargo && (
                        <div className="grid gap-4 sm:grid-cols-3">
                            <FormField
                                label="Getiren"
                                htmlFor="dropoff_name"
                                error={errors.dropoff_name}
                            >
                                <Input
                                    id="dropoff_name"
                                    value={form.data.dropoff_name}
                                    onChange={(event) =>
                                        form.setData(
                                            'dropoff_name',
                                            event.target.value,
                                        )
                                    }
                                    placeholder="Ad soyad"
                                />
                            </FormField>
                            <FormField
                                label="Telefon"
                                htmlFor="dropoff_phone"
                                error={errors.dropoff_phone}
                            >
                                <Input
                                    id="dropoff_phone"
                                    type="tel"
                                    inputMode="tel"
                                    value={form.data.dropoff_phone}
                                    onChange={(event) =>
                                        form.setData(
                                            'dropoff_phone',
                                            event.target.value,
                                        )
                                    }
                                />
                            </FormField>
                            <FormField
                                label="Yakınlığı"
                                htmlFor="dropoff_relation"
                                error={errors.dropoff_relation}
                            >
                                <Input
                                    id="dropoff_relation"
                                    value={form.data.dropoff_relation}
                                    onChange={(event) =>
                                        form.setData(
                                            'dropoff_relation',
                                            event.target.value,
                                        )
                                    }
                                    placeholder="Eş, kurye, şoför…"
                                />
                            </FormField>
                        </div>
                    )}
                </div>
                <CustomFieldInputs
                    fields={customFields.service}
                    values={form.data.custom_fields}
                    onChange={(next) => form.setData('custom_fields', next)}
                    errors={errors}
                    categoryId={
                        found
                            ? found.category_id
                            : equipmentData.equipment_category_id
                    }
                    className="md:col-span-2"
                />
                <FormField
                    label="Kayıt notu"
                    htmlFor="intake_note"
                    error={errors.intake_note}
                    hint="Cihazın hâli (çizik, kırık vb.). Fişe basılır."
                >
                    <Textarea
                        id="intake_note"
                        rows={2}
                        value={form.data.intake_note}
                        onChange={(event) =>
                            form.setData('intake_note', event.target.value)
                        }
                    />
                </FormField>
                <FormField
                    label="Fotoğraflar"
                    hint="Cihazın kayıttaki hâlini belgeleyin."
                    className="md:col-span-2"
                >
                    <PhotoPicker
                        files={photos}
                        onChange={setPhotos}
                        max={10}
                        error={
                            errors.photos ??
                            Object.entries(errors).find(([key]) =>
                                key.startsWith('photos.'),
                            )?.[1]
                        }
                    />
                </FormField>
            </div>
            <FormExtensionSlot
                name="service.intake.fields"
                values={form.data.extensions}
                onChange={(next) => form.setData('extensions', next)}
                errors={form.errors}
                fields={{
                    complaint: form.data.complaint,
                    intake_note: form.data.intake_note,
                    // Kayıtlı cihaz seçildiyse (yeni cihazda boş): modül cihazın
                    // geçmiş bilgisinden öneri getirebilir (ör. garanti kaydı).
                    equipment_id: form.data.equipment_id,
                }}
                context={intakeExtensions}
                setField={(key, value) =>
                    form.setData((data) => ({ ...data, [key]: value }))
                }
            />
        </div>
    );

    return (
        <>
            <Head title="Servis kayıt" />

            <Page title="Servis kayıt">
                <form
                    onSubmit={submit}
                    className="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_20rem] xl:gap-8"
                >
                    <div className="flex min-w-0 flex-col gap-6">
                        <Stepper
                            current={step}
                            done={done}
                            // Kayıtlı cihazda müşteri adımı sahibi gösterir; cihaz
                            // el değiştirdiyse yeni sahip orada seçilir.
                            onSelect={setStep}
                        />

                        <section className="rounded-xl border bg-card">
                            <header className="rounded-t-[calc(var(--radius)-1px)] border-b bg-head px-4 py-4 text-head-foreground md:px-6">
                                <h2 className="text-lg font-semibold">
                                    {STEPS[step - 1].title}
                                </h2>
                                <p className="mt-0.5 text-sm text-muted-foreground">
                                    {STEPS[step - 1].hint}
                                </p>
                            </header>

                            <div className="px-4 py-5 md:px-6 md:py-6">
                                {step === 1 && equipmentStep}
                                {step === 2 && (
                                    <div className="flex flex-col gap-3">
                                        {transferNote}
                                        {customerStep}
                                    </div>
                                )}
                                {step === 3 && intakeStep}
                            </div>

                            <footer className="flex items-center justify-between gap-3 border-t px-4 py-3 md:px-6">
                                <Button
                                    type="button"
                                    variant="ghost"
                                    onClick={back}
                                    className={cn(step === 1 && 'invisible')}
                                >
                                    <ArrowLeft />
                                    Geri
                                </Button>

                                {step === 3 ? (
                                    <div className="flex flex-wrap justify-end gap-2">
                                        <Button
                                            type="button"
                                            variant="outline"
                                            disabled={
                                                form.processing ||
                                                !done[1] ||
                                                !done[2] ||
                                                !done[3]
                                            }
                                            onClick={() => save(true)}
                                        >
                                            <Printer />
                                            Kaydet ve yazdır
                                        </Button>
                                        <Button
                                            type="submit"
                                            disabled={
                                                form.processing ||
                                                !done[1] ||
                                                !done[2] ||
                                                !done[3]
                                            }
                                        >
                                            {form.processing ? (
                                                <Spinner />
                                            ) : (
                                                <Save />
                                            )}
                                            Kaydet
                                        </Button>
                                    </div>
                                ) : (
                                    <Button
                                        type="button"
                                        onClick={next}
                                        disabled={!done[step]}
                                    >
                                        İleri
                                        <ArrowRight />
                                    </Button>
                                )}
                            </footer>
                        </section>
                    </div>

                    {/* Masaüstünde girilenlerin özeti; telefonda arıza adımında. */}
                    <aside className="sticky top-24 hidden overflow-hidden rounded-xl border bg-card lg:block">
                        <h2 className="border-b bg-head px-4 py-3 text-sm font-semibold text-head-foreground">
                            Kayıt özeti
                        </h2>
                        <div className="divide-y">
                            <AsideRow
                                icon={<MonitorSmartphone />}
                                title="Cihaz"
                                onClick={() => setStep(1)}
                            >
                                {found || newEquipmentLabel ? (
                                    <>
                                        <span className="block font-medium">
                                            {found
                                                ? found.label
                                                : newEquipmentLabel}
                                        </span>
                                        <span className="font-mono text-xs text-muted-foreground uppercase">
                                            {(found
                                                ? found.serial_no
                                                : equipmentData.serial_no) ||
                                                'Seri no yok'}
                                        </span>
                                    </>
                                ) : (
                                    <span className="text-muted-foreground">
                                        Seçilmedi
                                    </span>
                                )}
                            </AsideRow>
                            <AsideRow
                                icon={<User />}
                                title="Müşteri"
                                onClick={done[1] ? () => setStep(2) : undefined}
                            >
                                {summaryCustomer?.name ? (
                                    <>
                                        <span className="block font-medium">
                                            {summaryCustomer.name}
                                        </span>
                                        {summaryCustomer.phone && (
                                            <span className="text-xs text-muted-foreground tabular-nums">
                                                {summaryCustomer.phone}
                                            </span>
                                        )}
                                    </>
                                ) : (
                                    <span className="text-muted-foreground">
                                        Seçilmedi
                                    </span>
                                )}
                            </AsideRow>
                            <AsideRow
                                icon={<ClipboardCheck />}
                                title="Arıza"
                                onClick={
                                    done[1] && done[2]
                                        ? () => setStep(3)
                                        : undefined
                                }
                            >
                                {form.data.faults.length > 0 ||
                                form.data.complaint.trim() !== '' ? (
                                    <span className="line-clamp-3">
                                        {[
                                            form.data.faults.join(', '),
                                            form.data.complaint.trim(),
                                        ]
                                            .filter(Boolean)
                                            .join(' · ')}
                                    </span>
                                ) : (
                                    <span className="text-muted-foreground">
                                        Yazılmadı
                                    </span>
                                )}
                            </AsideRow>
                        </div>
                    </aside>
                </form>
            </Page>
        </>
    );
}

ServiceCreate.layout = {
    breadcrumbs: [{ title: 'Servis kayıt', href: create() }],
};
