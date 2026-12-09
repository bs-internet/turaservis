import { Form, Head, Link, router, useForm } from '@inertiajs/react';
import {
    Activity,
    ChevronDown,
    ClipboardCheck,
    FileText,
    Globe2,
    LayoutList,
    LogIn,
    LogOut,
    Mail,
    MailCheck,
    MonitorCheck,
    MonitorSmartphone,
    MoreHorizontal,
    Pencil,
    Plus,
    RefreshCw,
    Send,
    UserCheck,
    UserX,
    Wrench,
    X,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useState } from 'react';
import type { ComponentType } from 'react';
import MembersController from '@/actions/App/Http/Controllers/Panel/Members/MembersController';
import InputError from '@/components/input-error';
import { ActivityChanges } from '@/components/panel/activity-changes';
import { CustomFieldList } from '@/components/panel/custom-fields';
import { FormField } from '@/components/panel/form';
import { DeleteSection, FormSheet } from '@/components/panel/form-sheet';
import {
    EmptyState,
    InfoRow,
    PageHeader,
    Section,
    TableCard,
} from '@/components/panel/page';
import { ScanIntakeDialog } from '@/components/panel/scan-intake';
import { StatusPill } from '@/components/panel/status-pill';
import { SearchSelect } from '@/components/search-select';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { useExtensionTabs } from '@/lib/extensions';
import { formatDate as formatShortDate } from '@/lib/format';
import { formatMinor } from '@/lib/money';
import { cn } from '@/lib/utils';
import { show as equipmentShow } from '@/routes/panel/equipment';
import { edit, index } from '@/routes/panel/members';
import {
    destroy as contactDestroy,
    store as contactStore,
    update as contactUpdate,
} from '@/routes/panel/members/contacts';
import {
    download as statementDownload,
    email as statementEmail,
} from '@/routes/panel/members/statement';
import { show as serviceShow } from '@/routes/panel/service';
import type { CustomFieldDisplay } from '@/types';
import type {
    Activity as ActivityItem,
    Customer,
    CustomerContact,
    EditableUserStatus,
    Equipment,
    DetailExtensions,
    ServiceRecordListItem,
    UserSessionLog,
} from '@/types';

type Props = {
    user: {
        data: Customer;
    };
    equipment: {
        data: Equipment[];
    };
    serviceRecords: {
        data: ServiceRecordListItem[];
    };
    activities: {
        data: ActivityItem[];
    };
    sessions: {
        data: UserSessionLog[];
    };
    /** Dolu özel alanlar (Servis Tanımları → Özel Alanlar). */
    customFields: CustomFieldDisplay[];
    /** Modüllerin müşteri kartı sekmelerine verdiği veri. */
    extensions?: DetailExtensions;
};

function formatDate(value: string | null | undefined): string {
    if (!value) {
        return '-';
    }

    return new Date(value).toLocaleString('tr-TR');
}

function statusLabel(status: Customer['status']): string {
    switch (status) {
        case 'active':
            return 'Aktif';
        case 'passive':
            return 'Pasif';
        case 'draft':
            return 'Kısıtlı';
        default:
            return String(status);
    }
}

function statusVariant(
    status: Customer['status'],
): 'default' | 'secondary' | 'destructive' | 'outline' {
    switch (status) {
        case 'active':
            return 'default';
        case 'passive':
            return 'destructive';
        case 'draft':
            return 'secondary';
        default:
            return 'outline';
    }
}

function eventLabel(event: string | null): string {
    switch (event) {
        case 'created':
            return 'Oluşturuldu';
        case 'updated':
            return 'Güncellendi';
        case 'deleted':
            return 'Silindi';
        case 'session_revoked':
            return 'Oturum kapatıldı';
        case 'access_granted':
            return 'Üyelik açıldı';
        case 'access_revoked':
            return 'Üyelik kapatıldı';
        default:
            return event ?? 'Kayıt';
    }
}

function eventVariant(
    event: string | null,
): 'default' | 'secondary' | 'destructive' | 'outline' {
    switch (event) {
        case 'created':
            return 'default';
        case 'updated':
            return 'secondary';
        case 'deleted':
            return 'destructive';
        default:
            return 'outline';
    }
}

const STATEMENT_SCOPES: { value: string; label: string; hint: string }[] = [
    {
        value: 'selected',
        label: 'Seçili servisler',
        hint: 'Listede işaretlediğiniz servisler.',
    },
    {
        value: 'all',
        label: 'Tüm servisler',
        hint: 'Müşterinin bütün kayıtları.',
    },
    {
        value: 'range',
        label: 'Tarih aralığı',
        hint: 'Kayıt tarihi aralıktaki servisler.',
    },
    {
        value: 'unpaid',
        label: 'Ödenmemiş servisler',
        hint: 'Kalan borcu olan servisler.',
    },
    {
        value: 'paid',
        label: 'Ödenmiş servisler',
        hint: 'Borcu kapanmış servisler.',
    },
];

/**
 * Servis dökümü: seçili servisler, tümü, tarih aralığı ya da ödenmiş /
 * ödenmemiş servisler PDF olarak e-postayla gönderilir (ya da açılır).
 */
function StatementSheet({
    userId,
    selected,
    emails,
    onClose,
}: {
    userId: string;
    selected: string[];
    /** Önerilecek adresler (müşteri ve yetkililer). */
    emails: string[];
    onClose: () => void;
}) {
    const form = useForm({
        scope: selected.length > 0 ? 'selected' : 'all',
        records: selected,
        from: '',
        to: '',
        email: emails[0] ?? '',
    });

    const query = {
        scope: form.data.scope,
        records: form.data.scope === 'selected' ? form.data.records : undefined,
        from:
            form.data.scope === 'range'
                ? form.data.from || undefined
                : undefined,
        to: form.data.scope === 'range' ? form.data.to || undefined : undefined,
    };

    form.transform((data) => ({ ...data, ...query }));

    const submit = () =>
        form.post(statementEmail(userId).url, {
            preserveScroll: true,
            onSuccess: onClose,
        });

    return (
        <FormSheet
            title="Servis dökümü gönder"
            description="Seçtiğiniz servisler PDF olarak e-postaya eklenir."
            onSubmit={submit}
            onClose={onClose}
            processing={form.processing}
            submitLabel="Gönder"
            submitIcon={<Send />}
        >
            <FormField
                label="Servisler"
                error={form.errors.scope ?? form.errors.records}
            >
                <div role="radiogroup" className="flex flex-col gap-1.5">
                    {STATEMENT_SCOPES.map((scope) => {
                        const disabled =
                            scope.value === 'selected' && selected.length === 0;
                        const active = form.data.scope === scope.value;

                        return (
                            <button
                                key={scope.value}
                                type="button"
                                role="radio"
                                aria-checked={active}
                                disabled={disabled}
                                onClick={() =>
                                    form.setData('scope', scope.value)
                                }
                                className={cn(
                                    'flex items-start gap-3 rounded-lg border px-3 py-2 text-left text-sm transition-colors disabled:cursor-not-allowed disabled:opacity-50',
                                    active
                                        ? 'border-primary bg-primary/5'
                                        : 'hover:bg-accent/60',
                                )}
                            >
                                <span
                                    className={cn(
                                        'mt-0.5 flex size-4 shrink-0 items-center justify-center rounded-full border',
                                        active && 'border-primary',
                                    )}
                                >
                                    {active && (
                                        <span className="size-2 rounded-full bg-primary" />
                                    )}
                                </span>
                                <span>
                                    <span className="block font-medium">
                                        {scope.label}
                                        {scope.value === 'selected' &&
                                            selected.length > 0 &&
                                            ` (${selected.length})`}
                                    </span>
                                    <span className="block text-xs text-muted-foreground">
                                        {disabled
                                            ? 'Önce Servisler listesinden seçin.'
                                            : scope.hint}
                                    </span>
                                </span>
                            </button>
                        );
                    })}
                </div>
            </FormField>

            {form.data.scope === 'range' && (
                <div className="grid grid-cols-2 gap-3">
                    <FormField
                        label="Başlangıç"
                        htmlFor="statement_from"
                        error={form.errors.from}
                    >
                        <Input
                            id="statement_from"
                            type="date"
                            value={form.data.from}
                            onChange={(event) =>
                                form.setData('from', event.target.value)
                            }
                        />
                    </FormField>
                    <FormField
                        label="Bitiş"
                        htmlFor="statement_to"
                        error={form.errors.to}
                    >
                        <Input
                            id="statement_to"
                            type="date"
                            value={form.data.to}
                            onChange={(event) =>
                                form.setData('to', event.target.value)
                            }
                        />
                    </FormField>
                </div>
            )}

            <FormField
                label="E-posta adresi"
                htmlFor="statement_email"
                error={form.errors.email}
                hint={
                    emails.length > 0
                        ? 'Müşterinin ve yetkililerin adresleri önerilir; başka adres de yazılabilir.'
                        : 'Müşterinin kayıtlı e-postası yok; adresi yazın.'
                }
                required
            >
                <Input
                    id="statement_email"
                    type="email"
                    list="statement-emails"
                    value={form.data.email}
                    onChange={(event) =>
                        form.setData('email', event.target.value)
                    }
                />
                <datalist id="statement-emails">
                    {emails.map((email) => (
                        <option key={email} value={email} />
                    ))}
                </datalist>
            </FormField>

            <Button asChild variant="ghost" size="sm" className="self-start">
                <a
                    href={statementDownload(userId, { query }).url}
                    target="_blank"
                    rel="noopener"
                >
                    <FileText />
                    PDF'i önizle
                </a>
            </Button>
        </FormSheet>
    );
}

/** Yetkili kişi ekleme / düzenleme (sağdan açılan panel). */
function ContactSheet({
    userId,
    contact,
    onClose,
}: {
    userId: string;
    contact: CustomerContact | null;
    onClose: () => void;
}) {
    const form = useForm({
        name: contact?.name ?? '',
        position: contact?.position ?? '',
        email: contact?.email ?? '',
        phone: contact?.phone_display ?? '',
    });

    const submit = () => {
        const options = { preserveScroll: true, onSuccess: onClose };

        if (contact === null) {
            form.post(contactStore(userId).url, options);
        } else {
            form.put(
                contactUpdate({ user: userId, contact: contact.id }).url,
                options,
            );
        }
    };

    return (
        <FormSheet
            title={contact === null ? 'Yetkili ekle' : 'Yetkiliyi düzenle'}
            description="Firmada görüştüğünüz kişi."
            onSubmit={submit}
            onClose={onClose}
            processing={form.processing}
            danger={
                contact !== null && (
                    <DeleteSection
                        action={contactDestroy({
                            user: userId,
                            contact: contact.id,
                        })}
                        title="Yetkiliyi sil"
                        confirmTitle={`${contact.name} silinsin mi?`}
                        description="Yetkili bu firmanın kartından kaldırılır."
                    />
                )
            }
        >
            <FormField
                label="Ad soyad"
                htmlFor="contact_name"
                error={form.errors.name}
                required
            >
                <Input
                    id="contact_name"
                    value={form.data.name}
                    onChange={(event) =>
                        form.setData('name', event.target.value)
                    }
                    autoComplete="off"
                    autoFocus
                />
            </FormField>
            <FormField
                label="Görevi"
                htmlFor="contact_position"
                error={form.errors.position}
                hint="İsteğe bağlı. Örn. Satın alma, Muhasebe"
            >
                <Input
                    id="contact_position"
                    value={form.data.position}
                    onChange={(event) =>
                        form.setData('position', event.target.value)
                    }
                    autoComplete="off"
                />
            </FormField>
            <FormField
                label="Telefon"
                htmlFor="contact_phone"
                error={form.errors.phone}
                hint="Örn. 0532 123 45 67"
            >
                <Input
                    id="contact_phone"
                    type="tel"
                    inputMode="tel"
                    value={form.data.phone}
                    onChange={(event) =>
                        form.setData('phone', event.target.value)
                    }
                />
            </FormField>
            <FormField
                label="E-posta"
                htmlFor="contact_email"
                error={form.errors.email}
            >
                <Input
                    id="contact_email"
                    type="email"
                    value={form.data.email}
                    onChange={(event) =>
                        form.setData('email', event.target.value)
                    }
                    autoComplete="off"
                />
            </FormField>
        </FormSheet>
    );
}

export default function Show({
    user,
    equipment,
    serviceRecords,
    activities,
    sessions,
    customFields,
    extensions = {},
}: Props) {
    const extensionTabs = useExtensionTabs('customer');
    const currentUser = user.data;
    const hasAccess = currentUser.app_access_at !== null;
    const anonymized = Boolean(currentUser.anonymized_at);
    const activityItems = activities.data;
    const sessionItems = sessions.data;
    const [verifyEmailDialogOpen, setVerifyEmailDialogOpen] =
        useState<boolean>(false);
    const [emailChangeDialogOpen, setEmailChangeDialogOpen] =
        useState<boolean>(false);
    const [statusDialogOpen, setStatusDialogOpen] = useState<boolean>(false);
    const [grantDialogOpen, setGrantDialogOpen] = useState<boolean>(false);
    const [revokeDialogOpen, setRevokeDialogOpen] = useState<boolean>(false);
    const [tab, setTab] = useState<string>('general');
    // "Servis kaydı aç": seri no kutusu, müşteri seçili gelir.
    const [intakeOpen, setIntakeOpen] = useState(false);
    // Servis dökümü: seçili servisler ve gönderim paneli.
    const [selected, setSelected] = useState<string[]>([]);
    const [statementOpen, setStatementOpen] = useState(false);
    const toggleSelected = (id: string) =>
        setSelected((list) =>
            list.includes(id)
                ? list.filter((item) => item !== id)
                : [...list, id],
        );
    // Yetkili yan paneli: 'new' ekleme, kayıt düzenleme.
    const [contactSheet, setContactSheet] = useState<
        CustomerContact | 'new' | null
    >(null);
    const [statusValue, setStatusValue] = useState<EditableUserStatus>(
        currentUser.status === 'active' ? 'passive' : 'active',
    );

    const openStatusDialog = (): void => {
        setStatusValue(currentUser.status === 'active' ? 'passive' : 'active');
        setStatusDialogOpen(true);
    };

    const services = serviceRecords.data;
    const openServices = services.filter((record) => !record.is_closed).length;
    const allSelected =
        services.length > 0 && selected.length === services.length;
    const totalBalance = services.reduce(
        (sum, record) => sum + Math.max(record.balance, 0),
        0,
    );

    // Servis kaydı detayındaki sekme şeridiyle aynı görünüm (sekmeler sayfa içi).
    const tabItems: {
        key: string;
        title: string;
        icon?: LucideIcon | null;
        count?: number;
    }[] = [
        { key: 'general', title: 'Genel', icon: LayoutList },
        {
            key: 'services',
            title: 'Servisler',
            icon: Wrench,
            count: services.length,
        },
        {
            key: 'equipment',
            title: 'Cihazlar',
            icon: MonitorSmartphone,
            count: equipment.data.length,
        },
        { key: 'activities', title: 'Etkinlik', icon: Activity },
        { key: 'sessions', title: 'Oturumlar', icon: MonitorCheck },
        ...extensionTabs.map((tab) => ({
            key: `x-${tab.key}`,
            title: tab.title,
            icon: tab.icon,
        })),
    ];

    return (
        <>
            <Head title={currentUser.name} />

            <div className="flex flex-1 flex-col">
                <PageHeader
                    title={currentUser.name}
                    badge={
                        <>
                            <Badge variant="outline">
                                {currentUser.type_label}
                            </Badge>
                            {anonymized && (
                                <Badge variant="destructive">
                                    Kişisel veriler silindi
                                </Badge>
                            )}
                        </>
                    }
                    description={
                        [
                            currentUser.phone_display,
                            currentUser.email,
                            [currentUser.district, currentUser.city]
                                .filter(Boolean)
                                .join(', '),
                        ]
                            .filter(Boolean)
                            .join(' · ') || undefined
                    }
                    actions={
                        !anonymized && (
                            // Telefonda iki sütun; ana eylem en üstte, tam genişlikte.
                            <div className="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap sm:items-center">
                                <Button asChild variant="outline">
                                    <Link href={edit(currentUser.id)}>
                                        <Pencil />
                                        Düzenle
                                    </Link>
                                </Button>
                                <DropdownMenu>
                                    <DropdownMenuTrigger asChild>
                                        <Button variant="outline">
                                            <MoreHorizontal />
                                            Diğer
                                            <ChevronDown />
                                        </Button>
                                    </DropdownMenuTrigger>
                                    <DropdownMenuContent
                                        align="end"
                                        className="w-60"
                                    >
                                        <DropdownMenuGroup>
                                            {hasAccess ? (
                                                <DropdownMenuItem
                                                    onSelect={() =>
                                                        setRevokeDialogOpen(
                                                            true,
                                                        )
                                                    }
                                                >
                                                    <UserX />
                                                    Üyeliği kapat
                                                </DropdownMenuItem>
                                            ) : (
                                                <DropdownMenuItem
                                                    onSelect={() =>
                                                        setGrantDialogOpen(true)
                                                    }
                                                >
                                                    <UserCheck />
                                                    Üyelik aç
                                                </DropdownMenuItem>
                                            )}
                                        </DropdownMenuGroup>
                                        <DropdownMenuSeparator />
                                        <DropdownMenuGroup>
                                            {currentUser.email !== null &&
                                                !currentUser.email_verified_at && (
                                                    <DropdownMenuItem
                                                        onSelect={() =>
                                                            setVerifyEmailDialogOpen(
                                                                true,
                                                            )
                                                        }
                                                    >
                                                        <MailCheck />
                                                        E-posta adresini onayla
                                                    </DropdownMenuItem>
                                                )}
                                            {hasAccess && (
                                                <DropdownMenuItem
                                                    onSelect={() =>
                                                        setEmailChangeDialogOpen(
                                                            true,
                                                        )
                                                    }
                                                >
                                                    <Mail />
                                                    E-posta adresini değiştir
                                                </DropdownMenuItem>
                                            )}
                                            <DropdownMenuItem
                                                onSelect={openStatusDialog}
                                            >
                                                <RefreshCw />
                                                Durum değiştir
                                            </DropdownMenuItem>
                                        </DropdownMenuGroup>
                                    </DropdownMenuContent>
                                </DropdownMenu>
                                {currentUser.account_id && (
                                    <Button
                                        className="max-sm:order-first max-sm:col-span-2"
                                        onClick={() => setIntakeOpen(true)}
                                    >
                                        <ClipboardCheck />
                                        Servis kaydı aç
                                    </Button>
                                )}
                            </div>
                        )
                    }
                >
                    <nav
                        aria-label="Müşteri kartı"
                        className="-mx-4 [scrollbar-width:none] overflow-x-auto px-4 md:mx-0 md:px-0 [&::-webkit-scrollbar]:hidden"
                    >
                        <div className="flex w-max items-stretch gap-1">
                            {tabItems.map((item) => {
                                const active = tab === item.key;

                                return (
                                    <button
                                        key={item.key}
                                        type="button"
                                        onClick={() => setTab(item.key)}
                                        aria-current={
                                            active ? 'page' : undefined
                                        }
                                        className={cn(
                                            'relative inline-flex h-11 items-center justify-center gap-1.5 px-3 text-sm font-medium whitespace-nowrap text-muted-foreground transition-colors hover:text-foreground [&_svg]:size-4 [&_svg]:shrink-0',
                                            active &&
                                                'font-semibold text-foreground',
                                        )}
                                    >
                                        {item.icon && <item.icon />}
                                        {item.title}
                                        {item.count !== undefined &&
                                            item.count > 0 && (
                                                <span
                                                    className={cn(
                                                        'rounded-full bg-card px-1.5 text-xs text-muted-foreground tabular-nums shadow-xs',
                                                        active &&
                                                            'bg-primary/10 text-primary',
                                                    )}
                                                >
                                                    {item.count}
                                                </span>
                                            )}
                                        {/* Etkin sekmenin alt çizgisi. */}
                                        {active && (
                                            <span
                                                aria-hidden
                                                className="absolute inset-x-3 -bottom-px h-0.5 rounded-full bg-primary"
                                            />
                                        )}
                                    </button>
                                );
                            })}
                        </div>
                    </nav>
                </PageHeader>

                <div className="flex flex-1 flex-col gap-5 px-4 pt-5 pb-6 md:gap-6 md:p-8">
                    {tab === 'general' && (
                        <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
                            <div className="flex min-w-0 flex-col gap-6">
                                <Section
                                    title={
                                        currentUser.type === 'corporate'
                                            ? 'Firma bilgileri'
                                            : 'Müşteri bilgileri'
                                    }
                                >
                                    <dl className="grid gap-x-8 sm:grid-cols-2">
                                        {currentUser.type === 'corporate' && (
                                            <InfoRow label="Ticari unvan">
                                                {currentUser.legal_name}
                                            </InfoRow>
                                        )}
                                        <InfoRow label="Telefon">
                                            {currentUser.phone_display}
                                        </InfoRow>
                                        <InfoRow label="E-posta">
                                            {currentUser.email}
                                        </InfoRow>
                                        <InfoRow
                                            label={
                                                currentUser.type === 'corporate'
                                                    ? 'Vergi no'
                                                    : 'TC kimlik no'
                                            }
                                        >
                                            {currentUser.tax_number}
                                        </InfoRow>
                                        {currentUser.type === 'corporate' && (
                                            <InfoRow label="Vergi dairesi">
                                                {currentUser.tax_office}
                                            </InfoRow>
                                        )}
                                        <InfoRow label="Konum">
                                            {[
                                                currentUser.district,
                                                currentUser.city,
                                                currentUser.postal_code,
                                            ]
                                                .filter(Boolean)
                                                .join(', ')}
                                        </InfoRow>
                                        <InfoRow label="Adres">
                                            {currentUser.address}
                                        </InfoRow>
                                    </dl>
                                    {customFields.length > 0 && (
                                        <div className="mt-3 border-t pt-2">
                                            <CustomFieldList
                                                items={customFields}
                                            />
                                        </div>
                                    )}
                                    {currentUser.notes && (
                                        <p className="mt-3 rounded-lg bg-muted/50 p-3 text-sm whitespace-pre-line text-muted-foreground">
                                            {currentUser.notes}
                                        </p>
                                    )}
                                </Section>

                                {currentUser.type === 'corporate' && (
                                    <Section
                                        title="Yetkili kişiler"
                                        flush
                                        actions={
                                            !anonymized && (
                                                <Button
                                                    variant="ghost"
                                                    size="sm"
                                                    onClick={() =>
                                                        setContactSheet('new')
                                                    }
                                                    disabled={
                                                        (
                                                            currentUser.contacts ??
                                                            []
                                                        ).length >= 20
                                                    }
                                                >
                                                    <Plus />
                                                    Yetkili ekle
                                                </Button>
                                            )
                                        }
                                    >
                                        {(currentUser.contacts ?? []).length ===
                                        0 ? (
                                            <p className="px-4 py-4 text-sm text-muted-foreground md:px-5">
                                                Henüz yetkili eklenmedi.
                                            </p>
                                        ) : (
                                            <ul className="divide-y">
                                                {(
                                                    currentUser.contacts ?? []
                                                ).map((contact) => (
                                                    <li
                                                        key={contact.id}
                                                        className="flex items-center gap-2 py-1.5 pr-2 pl-4 md:pl-5"
                                                    >
                                                        <div className="flex min-w-0 flex-1 flex-col gap-0.5 py-1.5 md:flex-row md:items-center md:gap-6">
                                                            <span className="min-w-0 md:w-1/3">
                                                                <span className="block truncate font-medium">
                                                                    {
                                                                        contact.name
                                                                    }
                                                                </span>
                                                                {contact.position && (
                                                                    <span className="block truncate text-xs text-muted-foreground">
                                                                        {
                                                                            contact.position
                                                                        }
                                                                    </span>
                                                                )}
                                                            </span>
                                                            <span className="text-sm text-muted-foreground tabular-nums md:w-1/3">
                                                                {contact.phone_display ? (
                                                                    <a
                                                                        href={`tel:${contact.phone}`}
                                                                        className="hover:underline"
                                                                    >
                                                                        {
                                                                            contact.phone_display
                                                                        }
                                                                    </a>
                                                                ) : (
                                                                    '-'
                                                                )}
                                                            </span>
                                                            <span className="truncate text-sm text-muted-foreground md:w-1/3">
                                                                {contact.email ? (
                                                                    <a
                                                                        href={`mailto:${contact.email}`}
                                                                        className="hover:underline"
                                                                    >
                                                                        {
                                                                            contact.email
                                                                        }
                                                                    </a>
                                                                ) : (
                                                                    '-'
                                                                )}
                                                            </span>
                                                        </div>
                                                        {!anonymized && (
                                                            <Button
                                                                variant="ghost"
                                                                size="icon"
                                                                title="Düzenle"
                                                                aria-label={`${contact.name} düzenle`}
                                                                onClick={() =>
                                                                    setContactSheet(
                                                                        contact,
                                                                    )
                                                                }
                                                            >
                                                                <Pencil />
                                                            </Button>
                                                        )}
                                                    </li>
                                                ))}
                                            </ul>
                                        )}
                                    </Section>
                                )}
                            </div>

                            <aside className="flex flex-col gap-6">
                                <Section title="Özet">
                                    <dl>
                                        <InfoRow label="Servis kaydı">
                                            {services.length}
                                        </InfoRow>
                                        <InfoRow label="Serviste">
                                            {openServices}
                                        </InfoRow>
                                        <InfoRow label="Kalan borç">
                                            {totalBalance > 0
                                                ? formatMinor(totalBalance)
                                                : '-'}
                                        </InfoRow>
                                        <InfoRow label="Kayıt tarihi">
                                            {formatDate(currentUser.created_at)}
                                        </InfoRow>
                                    </dl>
                                </Section>

                                <Section title="Üyelik">
                                    <div className="mb-3 flex flex-wrap gap-2">
                                        {hasAccess ? (
                                            <Badge variant="secondary">
                                                <UserCheck />
                                                Üyelik açık
                                            </Badge>
                                        ) : (
                                            <Badge variant="outline">
                                                Üyelik yok
                                            </Badge>
                                        )}
                                        {currentUser.status !== 'active' && (
                                            <Badge
                                                variant={statusVariant(
                                                    currentUser.status,
                                                )}
                                            >
                                                {statusLabel(
                                                    currentUser.status,
                                                )}
                                            </Badge>
                                        )}
                                    </div>
                                    {hasAccess ? (
                                        <dl>
                                            <InfoRow label="Açıldı">
                                                {formatDate(
                                                    currentUser.app_access_at,
                                                )}
                                            </InfoRow>
                                            <InfoRow label="E-posta">
                                                {currentUser.email_verified_at
                                                    ? 'Doğrulandı'
                                                    : 'Doğrulanmadı'}
                                            </InfoRow>
                                            <InfoRow label="Son giriş">
                                                {formatDate(
                                                    currentUser.last_login_at,
                                                )}
                                            </InfoRow>
                                        </dl>
                                    ) : (
                                        <div className="flex flex-col gap-3 text-sm text-muted-foreground">
                                            <p>
                                                Müşterinin üye alanına girişi
                                                kapalı. Üyelik açarsanız
                                                servislerini ve cihazlarını
                                                kendisi takip edebilir.
                                            </p>
                                            {!anonymized && (
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    size="sm"
                                                    className="self-start"
                                                    onClick={() =>
                                                        setGrantDialogOpen(true)
                                                    }
                                                >
                                                    <UserCheck />
                                                    Üyelik aç
                                                </Button>
                                            )}
                                        </div>
                                    )}
                                </Section>
                            </aside>
                        </div>
                    )}

                    {tab === 'services' &&
                        (services.length === 0 ? (
                            <EmptyState
                                icon={Wrench}
                                title="Servis kaydı yok"
                                description="Bu müşteri için açılmış servis kaydı bulunmuyor."
                            />
                        ) : (
                            <>
                                {/* Döküm: seçili servisler ya da süzgeçle, PDF olarak e-postayla. */}
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <div className="flex items-center gap-2 text-sm text-muted-foreground">
                                        {selected.length > 0 ? (
                                            <>
                                                <span className="font-medium text-foreground">
                                                    {selected.length} servis
                                                    seçili
                                                </span>
                                                <Button
                                                    variant="ghost"
                                                    size="sm"
                                                    onClick={() =>
                                                        setSelected([])
                                                    }
                                                >
                                                    <X />
                                                    Seçimi temizle
                                                </Button>
                                            </>
                                        ) : (
                                            'Döküme eklemek istediğiniz servisleri seçebilirsiniz.'
                                        )}
                                    </div>
                                    <Button
                                        variant="outline"
                                        onClick={() => setStatementOpen(true)}
                                    >
                                        <Send />
                                        Döküm gönder
                                    </Button>
                                </div>

                                <ul className="flex flex-col gap-2.5 md:hidden">
                                    {services.map((record) => (
                                        <li
                                            key={record.id}
                                            className="flex items-start rounded-xl border bg-card"
                                        >
                                            <Checkbox
                                                checked={selected.includes(
                                                    record.id,
                                                )}
                                                onCheckedChange={() =>
                                                    toggleSelected(record.id)
                                                }
                                                aria-label={`${record.number} seç`}
                                                className="mt-4 ml-4"
                                            />
                                            <Link
                                                href={serviceShow(record.id)}
                                                className="block min-w-0 flex-1 p-4 active:bg-accent/60"
                                            >
                                                <div className="flex items-center justify-between gap-2">
                                                    <span className="text-sm font-semibold tabular-nums">
                                                        {record.number}
                                                    </span>
                                                    {record.status && (
                                                        <StatusPill
                                                            name={
                                                                record.status
                                                                    .name
                                                            }
                                                            color={
                                                                record.status
                                                                    .color
                                                            }
                                                        />
                                                    )}
                                                </div>
                                                <div className="mt-2 truncate text-sm text-muted-foreground">
                                                    {record.equipment?.label}
                                                </div>
                                                <div className="mt-3 flex items-center justify-between text-xs text-muted-foreground">
                                                    <span>
                                                        Kayıt{' '}
                                                        {formatShortDate(
                                                            record.received_at,
                                                        )}
                                                    </span>
                                                    {record.balance > 0 && (
                                                        <span className="text-sm font-semibold text-foreground tabular-nums">
                                                            {formatMinor(
                                                                record.balance,
                                                            )}
                                                        </span>
                                                    )}
                                                </div>
                                            </Link>
                                        </li>
                                    ))}
                                </ul>

                                <div className="hidden md:block">
                                    <TableCard>
                                        <Table>
                                            <TableHeader>
                                                <TableRow>
                                                    <TableHead className="w-10">
                                                        <Checkbox
                                                            checked={
                                                                allSelected
                                                                    ? true
                                                                    : selected.length >
                                                                        0
                                                                      ? 'indeterminate'
                                                                      : false
                                                            }
                                                            onCheckedChange={() =>
                                                                setSelected(
                                                                    allSelected
                                                                        ? []
                                                                        : services.map(
                                                                              (
                                                                                  record,
                                                                              ) =>
                                                                                  record.id,
                                                                          ),
                                                                )
                                                            }
                                                            aria-label="Tümünü seç"
                                                        />
                                                    </TableHead>
                                                    <TableHead>
                                                        Servis no
                                                    </TableHead>
                                                    <TableHead>Cihaz</TableHead>
                                                    <TableHead>Durum</TableHead>
                                                    <TableHead>Kayıt</TableHead>
                                                    <TableHead className="text-right">
                                                        Kalan
                                                    </TableHead>
                                                </TableRow>
                                            </TableHeader>
                                            <TableBody>
                                                {services.map((record) => (
                                                    <TableRow
                                                        key={record.id}
                                                        className="cursor-pointer"
                                                        onClick={() =>
                                                            router.visit(
                                                                serviceShow(
                                                                    record.id,
                                                                ),
                                                            )
                                                        }
                                                    >
                                                        <TableCell
                                                            onClick={(event) =>
                                                                event.stopPropagation()
                                                            }
                                                        >
                                                            <Checkbox
                                                                checked={selected.includes(
                                                                    record.id,
                                                                )}
                                                                onCheckedChange={() =>
                                                                    toggleSelected(
                                                                        record.id,
                                                                    )
                                                                }
                                                                aria-label={`${record.number} seç`}
                                                            />
                                                        </TableCell>
                                                        <TableCell>
                                                            <Link
                                                                href={serviceShow(
                                                                    record.id,
                                                                )}
                                                                className="font-medium tabular-nums hover:underline"
                                                                onClick={(
                                                                    event,
                                                                ) =>
                                                                    event.stopPropagation()
                                                                }
                                                            >
                                                                {record.number}
                                                            </Link>
                                                        </TableCell>
                                                        <TableCell>
                                                            <div className="text-sm">
                                                                {record
                                                                    .equipment
                                                                    ?.label ??
                                                                    '-'}
                                                            </div>
                                                            {record.equipment
                                                                ?.serial_no && (
                                                                <div className="font-mono text-xs text-muted-foreground">
                                                                    {
                                                                        record
                                                                            .equipment
                                                                            .serial_no
                                                                    }
                                                                </div>
                                                            )}
                                                        </TableCell>
                                                        <TableCell>
                                                            {record.status && (
                                                                <StatusPill
                                                                    name={
                                                                        record
                                                                            .status
                                                                            .name
                                                                    }
                                                                    color={
                                                                        record
                                                                            .status
                                                                            .color
                                                                    }
                                                                />
                                                            )}
                                                        </TableCell>
                                                        <TableCell className="text-sm text-muted-foreground">
                                                            {formatShortDate(
                                                                record.received_at,
                                                            )}
                                                        </TableCell>
                                                        <TableCell className="text-right tabular-nums">
                                                            {record.balance > 0
                                                                ? formatMinor(
                                                                      record.balance,
                                                                  )
                                                                : '-'}
                                                        </TableCell>
                                                    </TableRow>
                                                ))}
                                            </TableBody>
                                        </Table>
                                    </TableCard>
                                </div>
                            </>
                        ))}

                    {tab === 'equipment' && (
                        <>
                            {equipment.data.length === 0 ? (
                                <EmptyState
                                    icon={MonitorSmartphone}
                                    title="Cihaz kaydı yok"
                                    description="Cihazlar servis kaydı açılırken eklenir ve burada listelenir."
                                />
                            ) : (
                                <TableCard>
                                    <Table>
                                        <TableHeader>
                                            <TableRow>
                                                <TableHead>Cihaz</TableHead>
                                                <TableHead>Seri no</TableHead>
                                                <TableHead className="text-right">
                                                    Servis
                                                </TableHead>
                                            </TableRow>
                                        </TableHeader>
                                        <TableBody>
                                            {equipment.data.map((item) => (
                                                <TableRow
                                                    key={item.id}
                                                    className="cursor-pointer"
                                                    onClick={() =>
                                                        router.visit(
                                                            equipmentShow(
                                                                item.id,
                                                            ),
                                                        )
                                                    }
                                                >
                                                    <TableCell>
                                                        <Link
                                                            href={equipmentShow(
                                                                item.id,
                                                            )}
                                                            className="font-medium hover:underline"
                                                            onClick={(event) =>
                                                                event.stopPropagation()
                                                            }
                                                        >
                                                            {item.label}
                                                        </Link>
                                                    </TableCell>
                                                    <TableCell className="font-mono text-xs">
                                                        {item.serial_no ?? '-'}
                                                    </TableCell>
                                                    <TableCell className="text-right tabular-nums">
                                                        {item.service_records_count ??
                                                            0}
                                                    </TableCell>
                                                </TableRow>
                                            ))}
                                        </TableBody>
                                    </Table>
                                </TableCard>
                            )}
                        </>
                    )}

                    {tab === 'activities' && (
                        <Section
                            title="Etkinlik"
                            description="Müşteriyle ilgili son 20 işlem kaydı."
                            flush
                        >
                            {activityItems.length === 0 ? (
                                <p className="px-4 py-4 text-sm text-muted-foreground md:px-5">
                                    Bu müşteri için henüz kayıtlı etkinlik
                                    bulunmuyor.
                                </p>
                            ) : (
                                <ul className="divide-y">
                                    {activityItems.map((activity) => (
                                        <li
                                            key={activity.id}
                                            className="flex flex-col gap-1 px-4 py-3 md:px-5"
                                        >
                                            <div className="flex flex-wrap items-center gap-2">
                                                <span className="font-medium">
                                                    {activity.description ??
                                                        eventLabel(
                                                            activity.event,
                                                        )}
                                                </span>
                                                <Badge
                                                    variant={eventVariant(
                                                        activity.event,
                                                    )}
                                                >
                                                    {eventLabel(activity.event)}
                                                </Badge>
                                            </div>
                                            <span className="text-xs text-muted-foreground">
                                                {formatDate(
                                                    activity.created_at,
                                                )}{' '}
                                                ·{' '}
                                                {activity.subject_label ?? '-'}{' '}
                                                · {activity.causer?.name ?? '-'}
                                            </span>
                                            <ActivityChanges
                                                activity={activity}
                                            />
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </Section>
                    )}

                    {tab === 'sessions' && (
                        <Section
                            title="Oturumlar"
                            description="Üye alanına son 20 giriş ve çıkış."
                            flush
                        >
                            {sessionItems.length === 0 ? (
                                <p className="px-4 py-4 text-sm text-muted-foreground md:px-5">
                                    Müşteri üye alanına giriş yaptığında
                                    kayıtlar burada listelenir.
                                </p>
                            ) : (
                                <ul className="divide-y">
                                    {sessionItems.map((session) => (
                                        <li
                                            key={session.id}
                                            className="flex min-w-0 flex-col gap-1 px-4 py-3 md:px-5"
                                        >
                                            <div className="flex flex-wrap items-center gap-2">
                                                <span className="font-medium">
                                                    {session.device} ·{' '}
                                                    {session.browser}
                                                </span>
                                                <Badge
                                                    variant={
                                                        session.logout_at
                                                            ? 'outline'
                                                            : 'secondary'
                                                    }
                                                >
                                                    {session.logout_at
                                                        ? 'Kapandı'
                                                        : 'Açık olabilir'}
                                                </Badge>
                                            </div>
                                            <span className="text-sm text-muted-foreground">
                                                {session.platform} · IP:{' '}
                                                {session.ip_address ?? '-'}
                                            </span>
                                            <div className="grid gap-1 text-xs text-muted-foreground sm:grid-cols-2">
                                                <span className="flex items-center gap-1.5">
                                                    <LogIn className="size-3.5" />
                                                    Giriş:{' '}
                                                    {formatDate(
                                                        session.login_at,
                                                    )}
                                                </span>
                                                <span className="flex items-center gap-1.5">
                                                    <LogOut className="size-3.5" />
                                                    Çıkış:{' '}
                                                    {formatDate(
                                                        session.logout_at,
                                                    )}
                                                </span>
                                            </div>
                                            <p className="flex min-w-0 items-center gap-1.5 text-xs text-muted-foreground">
                                                <Globe2 className="size-3.5 shrink-0" />
                                                <span className="truncate">
                                                    {session.user_agent ?? '-'}
                                                </span>
                                            </p>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </Section>
                    )}

                    {extensionTabs.map((extensionTab) => {
                        if (tab !== `x-${extensionTab.key}`) {
                            return null;
                        }

                        const Component =
                            extensionTab.component as ComponentType<{
                                customer: Customer;
                                extensions: DetailExtensions;
                            }>;

                        return (
                            <Component
                                key={extensionTab.key}
                                customer={currentUser}
                                extensions={extensions}
                            />
                        );
                    })}
                </div>
            </div>

            {statementOpen && (
                <StatementSheet
                    userId={currentUser.id}
                    selected={selected}
                    emails={[
                        currentUser.email,
                        ...(currentUser.contacts ?? []).map(
                            (contact) => contact.email,
                        ),
                    ].filter((email): email is string => Boolean(email))}
                    onClose={() => setStatementOpen(false)}
                />
            )}

            {currentUser.account_id && (
                <ScanIntakeDialog
                    open={intakeOpen}
                    onOpenChange={setIntakeOpen}
                    customer={{
                        id: currentUser.account_id,
                        name: currentUser.name,
                    }}
                />
            )}

            {/* Silinen yetkilinin paneli kendiliğinden kapanır. */}
            {(contactSheet === 'new' ||
                (contactSheet !== null &&
                    (currentUser.contacts ?? []).some(
                        (contact) => contact.id === contactSheet.id,
                    ))) && (
                <ContactSheet
                    userId={currentUser.id}
                    contact={contactSheet === 'new' ? null : contactSheet}
                    onClose={() => setContactSheet(null)}
                />
            )}

            <Dialog open={grantDialogOpen} onOpenChange={setGrantDialogOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Üyelik aç</DialogTitle>
                        <DialogDescription>
                            {currentUser.email
                                ? currentUser.name +
                                  ' üye alanına girebilecek. ' +
                                  currentUser.email +
                                  ' adresine parolasını belirlemesi için davet gönderilecek.'
                                : 'Üyelik açmak için önce müşteri kartına e-posta adresi girin.'}
                        </DialogDescription>
                    </DialogHeader>

                    {currentUser.email ? (
                        <Form
                            {...MembersController.grantAccess.form(
                                currentUser.id,
                            )}
                            options={{ preserveScroll: true }}
                            onSuccess={() => setGrantDialogOpen(false)}
                        >
                            {({ processing }) => (
                                <DialogFooter>
                                    <DialogClose asChild>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            disabled={processing}
                                        >
                                            <X />
                                            Vazgeç
                                        </Button>
                                    </DialogClose>
                                    <Button type="submit" disabled={processing}>
                                        {processing ? <Spinner /> : <Send />}
                                        Üyeliği aç ve davet gönder
                                    </Button>
                                </DialogFooter>
                            )}
                        </Form>
                    ) : (
                        <DialogFooter>
                            <DialogClose asChild>
                                <Button type="button" variant="outline">
                                    <X />
                                    Kapat
                                </Button>
                            </DialogClose>
                            <Button asChild>
                                <Link href={edit(currentUser.id)}>
                                    <Pencil />
                                    Kartı düzenle
                                </Link>
                            </Button>
                        </DialogFooter>
                    )}
                </DialogContent>
            </Dialog>

            <Dialog
                open={verifyEmailDialogOpen}
                onOpenChange={setVerifyEmailDialogOpen}
            >
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>E-posta adresini onayla</DialogTitle>
                        <DialogDescription>
                            {currentUser.email} adresini bu müşteri için
                            onaylamak istediğinize emin misiniz? İşlem
                            kaydedilecek ve müşteriye bilgilendirme e-postası
                            gönderilecek.
                        </DialogDescription>
                    </DialogHeader>

                    <Form
                        {...MembersController.verifyEmail.form(currentUser)}
                        options={{
                            preserveScroll: true,
                        }}
                        onSuccess={() => setVerifyEmailDialogOpen(false)}
                    >
                        {({ processing }) => (
                            <DialogFooter>
                                <DialogClose asChild>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        disabled={processing}
                                    >
                                        <X />
                                        Vazgeç
                                    </Button>
                                </DialogClose>
                                <Button type="submit" disabled={processing}>
                                    {processing ? <Spinner /> : <MailCheck />}
                                    E-postayı onayla
                                </Button>
                            </DialogFooter>
                        )}
                    </Form>
                </DialogContent>
            </Dialog>

            <Dialog
                open={emailChangeDialogOpen}
                onOpenChange={setEmailChangeDialogOpen}
            >
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>E-posta adresini değiştir</DialogTitle>
                        <DialogDescription>
                            Yeni adrese onay bağlantısı gönderilecek. Bağlantı
                            onaylandığında e-posta değişecek, yeni adres
                            onaylanacak ve üyenin oturumları kapatılacak.
                        </DialogDescription>
                    </DialogHeader>

                    <Form
                        {...MembersController.requestEmailChange.form(
                            currentUser,
                        )}
                        options={{
                            preserveScroll: true,
                        }}
                        onSuccess={() => setEmailChangeDialogOpen(false)}
                        resetOnSuccess={['email']}
                        className="flex flex-col gap-6"
                    >
                        {({ errors, processing }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="current_email">
                                        Var olan e-posta adresi
                                    </Label>
                                    <Input
                                        id="current_email"
                                        type="email"
                                        value={currentUser.email ?? ''}
                                        disabled
                                    />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="new_email">
                                        Yeni e-posta adresi
                                    </Label>
                                    <Input
                                        id="new_email"
                                        type="email"
                                        name="email"
                                        required
                                        autoComplete="email"
                                        placeholder="yeni@ornek.com"
                                        aria-invalid={Boolean(errors.email)}
                                    />
                                    <InputError message={errors.email} />
                                </div>

                                <DialogFooter>
                                    <DialogClose asChild>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            disabled={processing}
                                        >
                                            <X />
                                            Vazgeç
                                        </Button>
                                    </DialogClose>
                                    <Button type="submit" disabled={processing}>
                                        {processing ? <Spinner /> : <Send />}
                                        Onay bağlantısı gönder
                                    </Button>
                                </DialogFooter>
                            </>
                        )}
                    </Form>
                </DialogContent>
            </Dialog>

            <Dialog open={statusDialogOpen} onOpenChange={setStatusDialogOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Durum değiştir</DialogTitle>
                        <DialogDescription>
                            Müşteri kaydını aktif / pasif yapın. Pasif müşteri
                            üye alanına giremez.
                        </DialogDescription>
                    </DialogHeader>

                    <Form
                        {...MembersController.updateStatus.form(currentUser)}
                        options={{
                            preserveScroll: true,
                        }}
                        onSuccess={() => setStatusDialogOpen(false)}
                        className="flex flex-col gap-6"
                    >
                        {({ errors, processing }) => (
                            <>
                                <input
                                    type="hidden"
                                    name="status"
                                    value={statusValue}
                                />
                                <div className="grid gap-2">
                                    <Label>Yeni durum</Label>
                                    <SearchSelect
                                        value={statusValue}
                                        onChange={(value) =>
                                            setStatusValue(
                                                value as EditableUserStatus,
                                            )
                                        }
                                        options={[
                                            { value: 'active', label: 'Aktif' },
                                            {
                                                value: 'passive',
                                                label: 'Pasif',
                                            },
                                        ]}
                                    />
                                    <InputError message={errors.status} />
                                </div>

                                <DialogFooter>
                                    <DialogClose asChild>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            disabled={processing}
                                        >
                                            <X />
                                            Vazgeç
                                        </Button>
                                    </DialogClose>
                                    <Button type="submit" disabled={processing}>
                                        {processing ? (
                                            <Spinner />
                                        ) : (
                                            <RefreshCw />
                                        )}
                                        Durumu güncelle
                                    </Button>
                                </DialogFooter>
                            </>
                        )}
                    </Form>
                </DialogContent>
            </Dialog>

            <Dialog open={revokeDialogOpen} onOpenChange={setRevokeDialogOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Üyeliği kapat</DialogTitle>
                        <DialogDescription>
                            Müşteri üye alanına giremez, açık oturumları
                            kapanır. Müşteri kaydı, cihazları ve servis geçmişi
                            silinmez; üyeliği yeniden açabilirsiniz.
                        </DialogDescription>
                    </DialogHeader>

                    <Form
                        {...MembersController.revokeAccess.form(currentUser.id)}
                        options={{ preserveScroll: true }}
                        onSuccess={() => setRevokeDialogOpen(false)}
                    >
                        {({ processing }) => (
                            <DialogFooter>
                                <DialogClose asChild>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        disabled={processing}
                                    >
                                        <X />
                                        Vazgeç
                                    </Button>
                                </DialogClose>
                                <Button
                                    type="submit"
                                    variant="destructive"
                                    disabled={processing}
                                >
                                    {processing ? <Spinner /> : <UserX />}
                                    Üyeliği kapat
                                </Button>
                            </DialogFooter>
                        )}
                    </Form>
                </DialogContent>
            </Dialog>
        </>
    );
}

Show.layout = {
    breadcrumbs: [
        {
            title: 'Müşteriler',
            href: index(),
        },
    ],
};
