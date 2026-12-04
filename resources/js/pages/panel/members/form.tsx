import { Head, router, useForm } from '@inertiajs/react';
import { Building2, Plus, Trash2, User, UserCheck } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import type { ComponentProps, FormEvent } from 'react';
import { CustomFieldInputs } from '@/components/panel/custom-fields';
import { FormField, SelectInput } from '@/components/panel/form';
import { DeleteSection } from '@/components/panel/form-sheet';
import { FormActions, Page, Section } from '@/components/panel/page';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { FormExtensionSlot } from '@/lib/extensions';
import type { ExtensionValues } from '@/lib/extensions';
import { cn } from '@/lib/utils';
import {
    anonymize,
    create,
    index,
    show,
    store,
    update,
} from '@/routes/panel/members';
import type {
    Customer,
    CustomerType,
    CustomFieldDefinition,
    CustomFieldValues,
    Option,
} from '@/types';

type Props = {
    /** Düzenlemede müşteri; eklemede null. */
    user: { data: Customer } | null;
    types: Option[];
    cities: Option[];
    districts: Option[];
    /** Modül alanlarının başlangıç değerleri. */
    formExtensions?: ExtensionValues;
    /** Özel alanlar (Servis Tanımları → Özel Alanlar) ve değerleri. */
    customFields: CustomFieldDefinition[];
    customFieldValues: CustomFieldValues;
};

type ContactRow = {
    name: string;
    position: string;
    email: string;
    phone: string;
};

const emptyContact = (): ContactRow => ({
    name: '',
    position: '',
    email: '',
    phone: '',
});

type CustomerFormData = {
    type: CustomerType;
    name: string;
    phone: string;
    email: string;
    tax_number: string;
    tax_office: string;
    /** Kurumsalda ticari unvan; `name` firma adıdır. */
    legal_name: string;
    city_id: string;
    district_id: string;
    address: string;
    postal_code: string;
    notes: string;
    /** Kurumsal müşterinin yetkili kişileri. */
    contacts: ContactRow[];
    app_access: boolean;
    /** Modül alanları (`customer.form.fields` yuvası). */
    extensions: ExtensionValues;
    custom_fields: CustomFieldValues;
};

/** Tür seçimindeki simgeler. */
const TYPE_ICONS: Record<string, LucideIcon> = {
    individual: User,
    corporate: Building2,
};

const CONTACT_LIMIT = 20;

export default function CustomerForm({
    user,
    types,
    cities,
    districts,
    formExtensions,
    customFields,
    customFieldValues,
}: Props) {
    const customer = user?.data ?? null;
    const editing = customer !== null;

    const form = useForm<CustomerFormData>({
        type: customer?.type ?? 'individual',
        name: customer?.name ?? '',
        phone: customer?.phone_display ?? '',
        email: customer?.email ?? '',
        tax_number: customer?.tax_number ?? '',
        tax_office: customer?.tax_office ?? '',
        legal_name: customer?.legal_name ?? '',
        city_id: customer?.city_id ?? '',
        district_id: customer?.district_id ?? '',
        address: customer?.address ?? '',
        postal_code: customer?.postal_code ?? '',
        notes: customer?.notes ?? '',
        contacts: (customer?.contacts ?? []).map((contact) => ({
            name: contact.name,
            position: contact.position ?? '',
            email: contact.email ?? '',
            phone: contact.phone_display ?? '',
        })),
        app_access: false,
        extensions: (formExtensions ?? {}) as ExtensionValues,
        custom_fields: { ...customFieldValues },
    });

    const corporate = form.data.type === 'corporate';
    // Üyeliği açık müşterinin e-postası giriş adresidir; buradan değişmez.
    const emailLocked = customer !== null && customer.app_access_at !== null;

    const changeCity = (cityId: string) => {
        form.setData((data) => ({ ...data, city_id: cityId, district_id: '' }));
        router.reload({
            only: ['districts'],
            data: { city_id: cityId || undefined },
        });
    };

    const setContact = (
        position: number,
        field: keyof ContactRow,
        value: string,
    ) =>
        form.setData(
            'contacts',
            form.data.contacts.map((contact, index) =>
                index === position ? { ...contact, [field]: value } : contact,
            ),
        );

    const addContact = () =>
        form.setData('contacts', [...form.data.contacts, emptyContact()]);

    const removeContact = (position: number) =>
        form.setData(
            'contacts',
            form.data.contacts.filter((_, index) => index !== position),
        );

    const contactError = (position: number, field: keyof ContactRow) =>
        (form.errors as Record<string, string | undefined>)[
            `contacts.${position}.${field}`
        ];

    // Kurumsala geçince boş bir yetkili satırı hazır gelir.
    const changeType = (type: CustomerType) =>
        form.setData((data) => ({
            ...data,
            type,
            contacts:
                type === 'corporate' && data.contacts.length === 0
                    ? [emptyContact()]
                    : data.contacts,
        }));

    const filledContacts = (contacts: ContactRow[]) =>
        contacts.filter((contact) =>
            Object.values(contact).some((value) => value.trim() !== ''),
        );

    // Hiç doldurulmamış yetkili satırı gönderilmez (bireyselde hiçbiri).
    form.transform((data) => ({
        ...data,
        contacts:
            data.type === 'corporate' ? filledContacts(data.contacts) : [],
    }));

    const submit = (event: FormEvent) => {
        event.preventDefault();

        // Boş satırlar ekrandan da düşer; hata sırası (contacts.N) satırlarla eşleşir.
        const filled = filledContacts(form.data.contacts);

        if (filled.length !== form.data.contacts.length) {
            form.setData('contacts', filled);
        }

        if (customer !== null) {
            form.put(update(customer.id).url, { preserveScroll: true });
        } else {
            form.post(store().url, { preserveScroll: true });
        }
    };

    const contactField = (
        position: number,
        field: keyof ContactRow,
        label: string,
        props: Partial<ComponentProps<typeof Input>> = {},
        required = false,
    ) => (
        <FormField
            label={label}
            htmlFor={`contact-${position}-${field}`}
            error={contactError(position, field)}
            required={required}
        >
            <Input
                id={`contact-${position}-${field}`}
                value={form.data.contacts[position][field]}
                onChange={(event) =>
                    setContact(position, field, event.target.value)
                }
                autoComplete="off"
                aria-invalid={Boolean(contactError(position, field))}
                {...props}
            />
        </FormField>
    );

    return (
        <>
            <Head title={editing ? 'Müşteriyi düzenle' : 'Yeni müşteri'} />

            <Page
                title={
                    customer !== null
                        ? `${customer.name} — düzenle`
                        : 'Yeni müşteri'
                }
                description={
                    editing
                        ? 'Müşteri kartındaki bilgileri güncelleyin.'
                        : 'Kişi ya da firma kaydı; servis kaydı açarken müşteri olarak seçilir.'
                }
            >
                <form
                    onSubmit={submit}
                    className="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_20rem] xl:gap-8"
                >
                    <div className="flex min-w-0 flex-col gap-6">
                        <Section
                            title={
                                corporate ? 'Firma bilgileri' : 'Kişi bilgileri'
                            }
                            actions={
                                // Tür seçimi başlıkta: ayrı kart açmadan.
                                <div
                                    role="radiogroup"
                                    aria-label="Müşteri türü"
                                    className="inline-flex rounded-lg bg-muted p-0.5"
                                >
                                    {types.map((option) => {
                                        const Icon =
                                            TYPE_ICONS[option.value] ?? User;
                                        const active =
                                            form.data.type === option.value;

                                        return (
                                            <button
                                                key={option.value}
                                                type="button"
                                                role="radio"
                                                aria-checked={active}
                                                onClick={() =>
                                                    changeType(
                                                        option.value as CustomerType,
                                                    )
                                                }
                                                className={cn(
                                                    'inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-sm font-medium transition-colors',
                                                    active
                                                        ? 'bg-background text-foreground shadow-xs'
                                                        : 'text-muted-foreground hover:text-foreground',
                                                )}
                                            >
                                                <Icon className="size-4" />
                                                {option.label}
                                            </button>
                                        );
                                    })}
                                </div>
                            }
                        >
                            {form.errors.type && (
                                <p className="mb-3 text-sm text-destructive">
                                    {form.errors.type}
                                </p>
                            )}
                            <div className="grid gap-4 md:grid-cols-2">
                                <FormField
                                    label={corporate ? 'Firma adı' : 'Ad soyad'}
                                    htmlFor="name"
                                    error={form.errors.name}
                                    hint={
                                        corporate
                                            ? 'Kısa ad; listelerde ve servis kaydında bu yazar.'
                                            : undefined
                                    }
                                    required
                                    className={cn(
                                        !corporate && 'md:col-span-2',
                                    )}
                                >
                                    <Input
                                        id="name"
                                        value={form.data.name}
                                        onChange={(event) =>
                                            form.setData(
                                                'name',
                                                event.target.value,
                                            )
                                        }
                                        autoComplete="off"
                                        aria-invalid={Boolean(form.errors.name)}
                                        autoFocus={!editing}
                                    />
                                </FormField>

                                {corporate && (
                                    <FormField
                                        label="Ticari unvan"
                                        htmlFor="legal_name"
                                        error={form.errors.legal_name}
                                        hint="Resmî unvan; örn. Tura Bilişim Ltd. Şti."
                                    >
                                        <Input
                                            id="legal_name"
                                            value={form.data.legal_name}
                                            onChange={(event) =>
                                                form.setData(
                                                    'legal_name',
                                                    event.target.value,
                                                )
                                            }
                                            autoComplete="off"
                                            aria-invalid={Boolean(
                                                form.errors.legal_name,
                                            )}
                                        />
                                    </FormField>
                                )}

                                <FormField
                                    label={
                                        corporate ? 'Firma telefonu' : 'Telefon'
                                    }
                                    htmlFor="phone"
                                    error={form.errors.phone}
                                    hint="Örn. 0532 123 45 67"
                                >
                                    <Input
                                        id="phone"
                                        type="tel"
                                        inputMode="tel"
                                        value={form.data.phone}
                                        onChange={(event) =>
                                            form.setData(
                                                'phone',
                                                event.target.value,
                                            )
                                        }
                                        aria-invalid={Boolean(
                                            form.errors.phone,
                                        )}
                                    />
                                </FormField>

                                <FormField
                                    label={
                                        corporate
                                            ? 'Firma e-postası'
                                            : 'E-posta'
                                    }
                                    htmlFor="email"
                                    error={form.errors.email}
                                    hint={
                                        emailLocked
                                            ? 'Üyeliği açık müşterinin e-postası müşteri kartındaki "E-posta adresini değiştir" ile değişir.'
                                            : 'İsteğe bağlı; üyelik açmak için gerekli.'
                                    }
                                >
                                    <Input
                                        id="email"
                                        type="email"
                                        value={form.data.email}
                                        onChange={(event) =>
                                            form.setData(
                                                'email',
                                                event.target.value,
                                            )
                                        }
                                        disabled={emailLocked}
                                        aria-invalid={Boolean(
                                            form.errors.email,
                                        )}
                                    />
                                </FormField>

                                <FormField
                                    label={
                                        corporate
                                            ? 'Vergi numarası'
                                            : 'TC kimlik numarası'
                                    }
                                    htmlFor="tax_number"
                                    error={form.errors.tax_number}
                                    hint={corporate ? '10 hane' : '11 hane'}
                                >
                                    <Input
                                        id="tax_number"
                                        inputMode="numeric"
                                        maxLength={corporate ? 10 : 11}
                                        value={form.data.tax_number}
                                        onChange={(event) =>
                                            form.setData(
                                                'tax_number',
                                                event.target.value.replace(
                                                    /\D/g,
                                                    '',
                                                ),
                                            )
                                        }
                                        aria-invalid={Boolean(
                                            form.errors.tax_number,
                                        )}
                                    />
                                </FormField>

                                {corporate && (
                                    <FormField
                                        label="Vergi dairesi"
                                        htmlFor="tax_office"
                                        error={form.errors.tax_office}
                                    >
                                        <Input
                                            id="tax_office"
                                            value={form.data.tax_office}
                                            onChange={(event) =>
                                                form.setData(
                                                    'tax_office',
                                                    event.target.value,
                                                )
                                            }
                                            aria-invalid={Boolean(
                                                form.errors.tax_office,
                                            )}
                                        />
                                    </FormField>
                                )}
                            </div>
                        </Section>

                        {corporate && (
                            <Section
                                title="Yetkili kişiler"
                                description="Firmada görüştüğünüz kişiler; birden çok ekleyebilirsiniz."
                                actions={
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="sm"
                                        onClick={addContact}
                                        disabled={
                                            form.data.contacts.length >=
                                            CONTACT_LIMIT
                                        }
                                    >
                                        <Plus />
                                        Yetkili ekle
                                    </Button>
                                }
                            >
                                {form.data.contacts.length === 0 ? (
                                    <p className="text-sm text-muted-foreground">
                                        Henüz yetkili eklenmedi.
                                    </p>
                                ) : (
                                    <div className="-my-1 flex flex-col divide-y">
                                        {form.data.contacts.map(
                                            (contact, position) => (
                                                <div
                                                    key={position}
                                                    className="py-4 first:pt-1 last:pb-1"
                                                >
                                                    <div className="mb-3 flex items-center justify-between gap-2">
                                                        <span className="text-sm font-medium text-muted-foreground">
                                                            {position + 1}.
                                                            yetkili
                                                        </span>
                                                        <Button
                                                            type="button"
                                                            variant="ghost"
                                                            size="icon-sm"
                                                            onClick={() =>
                                                                removeContact(
                                                                    position,
                                                                )
                                                            }
                                                            aria-label={`${contact.name || `${position + 1}. yetkiliyi`} kaldır`}
                                                            title="Kaldır"
                                                        >
                                                            <Trash2 />
                                                        </Button>
                                                    </div>
                                                    <div className="grid gap-4 md:grid-cols-2">
                                                        {contactField(
                                                            position,
                                                            'name',
                                                            'Ad soyad',
                                                            {},
                                                            true,
                                                        )}
                                                        {contactField(
                                                            position,
                                                            'position',
                                                            'Görevi',
                                                            {
                                                                placeholder:
                                                                    'İsteğe bağlı',
                                                            },
                                                        )}
                                                        {contactField(
                                                            position,
                                                            'phone',
                                                            'Telefon',
                                                            {
                                                                type: 'tel',
                                                                inputMode:
                                                                    'tel',
                                                            },
                                                        )}
                                                        {contactField(
                                                            position,
                                                            'email',
                                                            'E-posta',
                                                            { type: 'email' },
                                                        )}
                                                    </div>
                                                </div>
                                            ),
                                        )}
                                    </div>
                                )}
                            </Section>
                        )}

                        <Section title="Adres">
                            <div className="grid gap-4 md:grid-cols-[1fr_1fr_140px]">
                                <FormField
                                    label="Açık adres"
                                    htmlFor="address"
                                    error={form.errors.address}
                                    className="md:col-span-3"
                                >
                                    <Textarea
                                        id="address"
                                        rows={2}
                                        placeholder="Mahalle, cadde / sokak, no"
                                        value={form.data.address}
                                        onChange={(event) =>
                                            form.setData(
                                                'address',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </FormField>

                                <FormField
                                    label="İl"
                                    htmlFor="city_id"
                                    error={form.errors.city_id}
                                >
                                    <SelectInput
                                        id="city_id"
                                        value={form.data.city_id}
                                        onChange={(value) => changeCity(value)}
                                        options={cities}
                                        placeholder="İl seçin"
                                    />
                                </FormField>

                                <FormField
                                    label="İlçe"
                                    htmlFor="district_id"
                                    error={form.errors.district_id}
                                >
                                    <SelectInput
                                        id="district_id"
                                        value={form.data.district_id}
                                        onChange={(value) =>
                                            form.setData('district_id', value)
                                        }
                                        options={districts}
                                        placeholder={
                                            form.data.city_id
                                                ? 'İlçe seçin'
                                                : 'Önce il seçin'
                                        }
                                        disabled={form.data.city_id === ''}
                                    />
                                </FormField>

                                <FormField
                                    label="Posta kodu"
                                    htmlFor="postal_code"
                                    error={form.errors.postal_code}
                                >
                                    <Input
                                        id="postal_code"
                                        inputMode="numeric"
                                        maxLength={5}
                                        placeholder="34000"
                                        value={form.data.postal_code}
                                        onChange={(event) =>
                                            form.setData(
                                                'postal_code',
                                                event.target.value.replace(
                                                    /\D/g,
                                                    '',
                                                ),
                                            )
                                        }
                                    />
                                </FormField>
                            </div>
                        </Section>

                        {customFields.length > 0 && (
                            <Section title="Ek bilgiler">
                                <CustomFieldInputs
                                    fields={customFields}
                                    values={form.data.custom_fields}
                                    onChange={(next) =>
                                        form.setData('custom_fields', next)
                                    }
                                    errors={form.errors}
                                />
                            </Section>
                        )}

                        <FormExtensionSlot
                            name="customer.form.fields"
                            values={form.data.extensions}
                            onChange={(next) =>
                                form.setData('extensions', next)
                            }
                            errors={form.errors}
                            context={{ customer }}
                        />

                        {customer && (
                            <Section title="Kişisel veriler (KVKK)">
                                <DeleteSection
                                    action={anonymize(customer.id)}
                                    title="Kişisel verileri sil"
                                    confirmTitle="Müşterinin kişisel verileri silinsin mi?"
                                    description="Ad, telefon, e-posta, vergi bilgileri, adres, yetkililer, üyelik ve servis fotoğrafları kalıcı olarak silinir. Servis ve tahsilat kayıtları “Anonim müşteri” adıyla kalır. Geri alınamaz; açık servisi olan müşteride yapılamaz."
                                />
                            </Section>
                        )}
                    </div>

                    <aside className="flex flex-col gap-6 lg:sticky lg:top-24">
                        <Section title="Üyelik ve not">
                            {customer !== null ? (
                                <div className="flex flex-col gap-2 text-sm">
                                    <span className="flex items-center gap-2 font-medium">
                                        <UserCheck className="size-4 text-muted-foreground" />
                                        {customer.app_access_at
                                            ? 'Üyelik açık'
                                            : 'Üyelik kapalı'}
                                    </span>
                                    <p className="text-muted-foreground">
                                        Üyelik müşteri kartındaki “Diğer”
                                        menüsünden açılıp kapatılır.
                                    </p>
                                </div>
                            ) : (
                                <div className="flex items-start gap-3">
                                    <Checkbox
                                        id="app_access"
                                        checked={form.data.app_access}
                                        onCheckedChange={(checked) =>
                                            form.setData(
                                                'app_access',
                                                checked === true,
                                            )
                                        }
                                    />
                                    <div className="grid gap-1">
                                        <Label htmlFor="app_access">
                                            Üyelik aç
                                        </Label>
                                        <p className="text-sm text-muted-foreground">
                                            Müşteri üye alanına girip
                                            servislerini takip edebilir.
                                            Parolasını belirlemesi için e-posta
                                            adresine davet gönderilir.
                                        </p>
                                    </div>
                                </div>
                            )}
                            <FormField
                                className="mt-5 border-t pt-5"
                                label="İç not"
                                htmlFor="notes"
                                error={form.errors.notes}
                                hint="Yalnız panelde görünür; müşteriye gösterilmez."
                            >
                                <Textarea
                                    id="notes"
                                    rows={5}
                                    value={form.data.notes}
                                    onChange={(event) =>
                                        form.setData(
                                            'notes',
                                            event.target.value,
                                        )
                                    }
                                />
                            </FormField>
                        </Section>

                        <FormActions
                            processing={form.processing}
                            cancel={
                                customer !== null ? show(customer.id) : index()
                            }
                        />
                    </aside>
                </form>
            </Page>
        </>
    );
}

CustomerForm.layout = {
    breadcrumbs: [
        { title: 'Müşteriler', href: index() },
        { title: 'Müşteri kartı', href: create() },
    ],
};
