import { Head, Link } from '@inertiajs/react';
import { ArrowRight, ClipboardCheck, Pencil, Wrench } from 'lucide-react';
import type { ReactNode } from 'react';
import { Page, Section } from '@/components/panel/page';
import { StatusPill } from '@/components/panel/status-pill';
import { Button } from '@/components/ui/button';
import {
    Empty,
    EmptyDescription,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
} from '@/components/ui/empty';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { Slot } from '@/lib/extensions';
import { formatDate } from '@/lib/format';
import { formatMinor } from '@/lib/money';
import { edit, index } from '@/routes/panel/equipment';
import { show as memberShow } from '@/routes/panel/members';
import {
    create as serviceCreate,
    show as serviceShow,
} from '@/routes/panel/service';
import type { CustomFieldDisplay } from '@/types';
import type {
    DetailExtensions,
    Equipment,
    ServiceRecordListItem,
} from '@/types';

type Props = {
    equipment: { data: Equipment };
    serviceRecords: { data: ServiceRecordListItem[] };
    /** Dolu özel alanlar. */
    customFields: CustomFieldDisplay[];
    /** Modüllerin cihaz kartı bölümlerine verdiği veri. */
    extensions?: DetailExtensions;
};

/** Cihaz bilgisi: küçük etiket, altında değer. */
function Field({ label, children }: { label: string; children: ReactNode }) {
    return (
        <div className="min-w-0">
            <dt className="text-xs text-muted-foreground">{label}</dt>
            <dd className="mt-1 text-sm font-medium break-words">
                {children || '-'}
            </dd>
        </div>
    );
}

/**
 * Cihaz detayı: üstte cihaz bilgileri (geniş ekranda dört sütun), varsa açık
 * servis uyarısı; altta bütün genişlikte servis geçmişi.
 */
export default function EquipmentShow({
    equipment: { data: equipment },
    serviceRecords,
    customFields,
    extensions = {},
}: Props) {
    const openService = serviceRecords.data.find(
        (record) => record.is_closed === false,
    );

    return (
        <>
            <Head title={equipment.label} />

            <Page
                title={equipment.label}
                description={
                    equipment.serial_no ? (
                        <span className="font-mono">{equipment.serial_no}</span>
                    ) : (
                        'Seri no yok'
                    )
                }
                actions={
                    <>
                        <Button variant="outline" asChild>
                            <Link href={edit(equipment.id)}>
                                <Pencil />
                                Düzenle
                            </Link>
                        </Button>
                        {/* Serviste olan cihaza ikinci kayıt açılmaz. */}
                        {!openService && (
                            <Button asChild>
                                <Link
                                    href={serviceCreate({
                                        query: { equipment: equipment.id },
                                    })}
                                >
                                    <ClipboardCheck />
                                    Servis kayıt
                                </Link>
                            </Button>
                        )}
                    </>
                }
            >
                {openService && (
                    <Link
                        href={serviceShow(openService.id)}
                        className="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-primary/30 bg-accent px-4 py-3 text-sm text-accent-foreground transition-colors hover:bg-accent/70"
                    >
                        <span className="flex flex-wrap items-center gap-x-3 gap-y-1">
                            <span className="font-semibold">
                                Cihaz serviste
                            </span>
                            <span className="tabular-nums">
                                {openService.number}
                            </span>
                            {openService.status && (
                                <StatusPill
                                    name={openService.status.name}
                                    color={openService.status.color}
                                />
                            )}
                        </span>
                        <span className="flex items-center gap-1 font-medium">
                            Kayda git
                            <ArrowRight className="size-4" />
                        </span>
                    </Link>
                )}

                <Section title="Cihaz bilgileri">
                    <dl className="grid grid-cols-2 gap-x-6 gap-y-5 lg:grid-cols-4">
                        <Field label="Kategori">{equipment.category}</Field>
                        <Field label="Marka">{equipment.brand}</Field>
                        <Field label="Model">{equipment.model}</Field>
                        <Field label="Seri no">
                            {equipment.serial_no && (
                                <span className="font-mono">
                                    {equipment.serial_no}
                                </span>
                            )}
                        </Field>
                        <Field label="Müşteri">
                            {equipment.customer &&
                                (equipment.customer.member_id ? (
                                    <Link
                                        href={memberShow(
                                            equipment.customer.member_id,
                                        )}
                                        className="text-primary hover:underline"
                                    >
                                        {equipment.customer.name}
                                    </Link>
                                ) : (
                                    equipment.customer.name
                                ))}
                        </Field>
                        <Field label="Kayıt tarihi">
                            {formatDate(equipment.created_at)}
                        </Field>
                        <Field label="Servis sayısı">
                            <span className="tabular-nums">
                                {serviceRecords.data.length}
                            </span>
                        </Field>
                        {customFields.map((field) => (
                            <Field key={field.label} label={field.label}>
                                {field.value}
                            </Field>
                        ))}
                    </dl>
                    {equipment.notes && (
                        <div className="mt-5 border-t pt-4">
                            <div className="text-xs text-muted-foreground">
                                Not
                            </div>
                            <p className="mt-1 text-sm whitespace-pre-line">
                                {equipment.notes}
                            </p>
                        </div>
                    )}
                </Section>

                <Slot
                    name="equipment.show"
                    equipment={equipment}
                    extensions={extensions}
                />

                {/* Cihazlar listesindeki "N kayıt" bağlantısı buraya iner. */}
                <span
                    id="servis-gecmisi"
                    className="-mt-2 block scroll-mt-24"
                />
                <Section title="Servis geçmişi" flush>
                    {serviceRecords.data.length === 0 ? (
                        <Empty>
                            <EmptyHeader>
                                <EmptyMedia variant="icon">
                                    <Wrench />
                                </EmptyMedia>
                                <EmptyTitle>Servis kaydı yok</EmptyTitle>
                                <EmptyDescription>
                                    Bu cihaz için açılmış servis kaydı
                                    bulunmuyor.
                                </EmptyDescription>
                            </EmptyHeader>
                        </Empty>
                    ) : (
                        <>
                            {/* Telefonda liste, geniş ekranda tablo. */}
                            <ul className="divide-y md:hidden">
                                {serviceRecords.data.map((record) => (
                                    <li key={record.id}>
                                        <Link
                                            href={serviceShow(record.id)}
                                            className="block px-4 py-3 active:bg-muted"
                                        >
                                            <div className="flex items-center justify-between gap-2">
                                                <span className="text-sm font-semibold tabular-nums">
                                                    {record.number}
                                                </span>
                                                {record.status && (
                                                    <StatusPill
                                                        name={
                                                            record.status.name
                                                        }
                                                        color={
                                                            record.status.color
                                                        }
                                                    />
                                                )}
                                            </div>
                                            <p className="mt-1 line-clamp-2 text-sm">
                                                {record.complaint}
                                            </p>
                                            <div className="mt-1 flex justify-between text-xs text-muted-foreground">
                                                <span>
                                                    Kayıt{' '}
                                                    {formatDate(
                                                        record.received_at,
                                                    )}
                                                </span>
                                                <span className="tabular-nums">
                                                    {formatMinor(
                                                        record.payable,
                                                    )}
                                                </span>
                                            </div>
                                        </Link>
                                    </li>
                                ))}
                            </ul>

                            <Table className="hidden md:table">
                                <TableHeader>
                                    <TableRow>
                                        <TableHead className="pl-5">
                                            Servis no
                                        </TableHead>
                                        <TableHead>Durum</TableHead>
                                        <TableHead>Kayıt</TableHead>
                                        <TableHead className="w-full">
                                            Arıza
                                        </TableHead>
                                        <TableHead className="pr-5 text-right">
                                            Tutar
                                        </TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {serviceRecords.data.map((record) => (
                                        <TableRow key={record.id}>
                                            <TableCell className="pl-5">
                                                <Link
                                                    href={serviceShow(
                                                        record.id,
                                                    )}
                                                    className="font-medium text-primary tabular-nums hover:underline"
                                                >
                                                    {record.number}
                                                </Link>
                                            </TableCell>
                                            <TableCell>
                                                {record.status && (
                                                    <StatusPill
                                                        name={
                                                            record.status.name
                                                        }
                                                        color={
                                                            record.status.color
                                                        }
                                                    />
                                                )}
                                            </TableCell>
                                            <TableCell className="text-muted-foreground">
                                                {formatDate(record.received_at)}
                                            </TableCell>
                                            <TableCell className="max-w-0 truncate">
                                                {record.complaint}
                                            </TableCell>
                                            <TableCell className="pr-5 text-right tabular-nums">
                                                {formatMinor(record.payable)}
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        </>
                    )}
                </Section>
            </Page>
        </>
    );
}

EquipmentShow.layout = {
    breadcrumbs: [{ title: 'Cihazlar', href: index() }],
};
