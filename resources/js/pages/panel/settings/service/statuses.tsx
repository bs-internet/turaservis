import { Head, useForm } from '@inertiajs/react';
import { Lock, Pencil, Plus } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { FormField } from '@/components/panel/form';
import { DeleteSection, FormSheet } from '@/components/panel/form-sheet';
import { Page, TableCard } from '@/components/panel/page';
import {
    STATUS_COLOR_LABELS,
    StatusDot,
    StatusPill,
} from '@/components/panel/status-pill';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { cn } from '@/lib/utils';
import {
    destroy,
    index,
    store,
    update,
} from '@/routes/panel/settings/service/statuses';

type ServiceStatus = {
    id: string;
    code: string;
    name: string;
    color: string;
    /** Durumu ekleyen eklenti; çekirdeğinkilerde null, işletmenin ara durumunda 'custom'. */
    source: string | null;
    /** İşletmenin eklediği, hiç kullanılmamış ara durum. */
    deletable: boolean;
    /** Eklentisi kapalıysa false: yeni kayıt bu duruma geçemez. */
    available: boolean;
    service_records_count: number;
};

type Props = {
    statuses: ServiceStatus[];
    colors: string[];
};

function StatusSheet({
    status,
    colors,
    onClose,
}: {
    /** null: yeni ara durum. */
    status: ServiceStatus | null;
    colors: string[];
    onClose: () => void;
}) {
    const form = useForm({
        name: status?.name ?? '',
        color: status?.color ?? 'amber',
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        const options = { preserveScroll: true, onSuccess: onClose };

        if (status) {
            form.put(update(status.id).url, options);
        } else {
            form.post(store().url, options);
        }
    };

    return (
        <FormSheet
            title={status ? 'Durumu düzenle' : 'Ara durum ekle'}
            description={
                status
                    ? 'Ad ve renk ekranda, fişte ve müşteriye gösterilen takip sayfasında görünür. Durumun akıştaki yeri değişmez.'
                    : 'Ara durum İşlemde ile Hazır arasına girer (ör. Parça bekliyor, Dış serviste); kayıt işleme alındıktan sonra seçilir.'
            }
            onSubmit={submit}
            onClose={onClose}
            processing={form.processing}
            danger={
                status?.deletable ? (
                    <DeleteSection
                        action={destroy(status.id)}
                        title="Durumu sil"
                        description="Hiçbir kayıtta kullanılmadığı için silinebilir."
                        confirmTitle={`"${status.name}" silinsin mi?`}
                    />
                ) : null
            }
        >
            <FormField
                label="Durum adı"
                htmlFor="name"
                error={form.errors.name}
                required
            >
                <Input
                    id="name"
                    value={form.data.name}
                    onChange={(event) =>
                        form.setData('name', event.target.value)
                    }
                    autoFocus
                    aria-invalid={Boolean(form.errors.name)}
                />
            </FormField>

            <FormField label="Renk" error={form.errors.color}>
                <div className="flex flex-wrap gap-2">
                    {colors.map((color) => (
                        <button
                            key={color}
                            type="button"
                            onClick={() => form.setData('color', color)}
                            aria-pressed={form.data.color === color}
                            className={cn(
                                'flex items-center gap-2 rounded-md border px-2.5 py-1.5 text-xs',
                                form.data.color === color
                                    ? 'border-primary ring-2 ring-primary/20'
                                    : 'hover:bg-muted',
                            )}
                        >
                            <StatusDot color={color} />
                            {STATUS_COLOR_LABELS[color] ?? color}
                        </button>
                    ))}
                </div>
            </FormField>

            <div className="rounded-lg bg-muted/50 p-3">
                <StatusPill
                    name={form.data.name || status?.name || 'Yeni durum'}
                    color={form.data.color}
                />
            </div>
        </FormSheet>
    );
}

export default function Statuses({ statuses, colors }: Props) {
    // undefined: kapalı, null: yeni ara durum.
    const [editing, setEditing] = useState<ServiceStatus | null | undefined>(
        undefined,
    );

    return (
        <>
            <Head title="Servis durumları" />

            <Page
                inset
                title="Servis Durumları"
                description="Servis kaydının aşamaları: Kabul edildi → İşlemde → Hazır → Teslim edildi; iptal her açık aşamadan yapılabilir. İşlemde ile Hazır arasına kendi ara durumlarınızı ekleyebilirsiniz."
                actions={
                    <Button onClick={() => setEditing(null)}>
                        <Plus />
                        Ara durum ekle
                    </Button>
                }
            >
                <TableCard>
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Durum</TableHead>
                                <TableHead>Kaynak</TableHead>
                                <TableHead className="text-right">
                                    Kayıt
                                </TableHead>
                                <TableHead className="w-16" />
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {statuses.map((status) => (
                                <TableRow key={status.id}>
                                    <TableCell>
                                        <StatusPill
                                            name={status.name}
                                            color={status.color}
                                        />
                                    </TableCell>
                                    <TableCell className="text-sm text-muted-foreground">
                                        <div className="flex items-center gap-2">
                                            {status.source === null ? (
                                                <span className="flex items-center gap-1">
                                                    <Lock className="size-3.5" />
                                                    Sistem
                                                </span>
                                            ) : status.source === 'custom' ? (
                                                <span>Ara durum</span>
                                            ) : (
                                                <span>
                                                    Eklenti: {status.source}
                                                </span>
                                            )}
                                            {!status.available && (
                                                <Badge variant="outline">
                                                    Eklentisi kapalı
                                                </Badge>
                                            )}
                                        </div>
                                    </TableCell>
                                    <TableCell className="text-right tabular-nums">
                                        {status.service_records_count}
                                    </TableCell>
                                    <TableCell>
                                        <div className="flex justify-end">
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon-sm"
                                                aria-label={`${status.name} düzenle`}
                                                onClick={() =>
                                                    setEditing(status)
                                                }
                                            >
                                                <Pencil />
                                            </Button>
                                        </div>
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                </TableCard>
            </Page>

            {editing !== undefined && (
                <StatusSheet
                    status={editing}
                    colors={colors}
                    onClose={() => setEditing(undefined)}
                />
            )}
        </>
    );
}

Statuses.layout = {
    breadcrumbs: [{ title: 'Servis Durumları', href: index() }],
};
