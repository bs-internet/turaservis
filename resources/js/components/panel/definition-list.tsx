import type { Method } from '@inertiajs/core';
import { Head, Link, router, useForm } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';
import {
    Archive,
    ArrowLeft,
    Pencil,
    Plus,
    RotateCcw,
    Trash2,
} from 'lucide-react';
import { useState } from 'react';
import type { FormEvent, ReactNode } from 'react';

import { ConfirmDelete } from '@/components/confirm-delete';
import { DataPagination } from '@/components/data-pagination';
import { FormField, SelectInput } from '@/components/panel/form';
import { DeleteSection, FormSheet } from '@/components/panel/form-sheet';
import { EmptyState, Page, TableCard } from '@/components/panel/page';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Switch } from '@/components/ui/switch';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import type { Option, Paginated, Status } from '@/types';

type RouteDef = { url: string; method: Method };

type DefinitionItem = {
    id: string;
    name: string;
    status?: Status;
    sort_order?: number;
};

export type DefinitionField = {
    name: string;
    label: string;
    type?: 'text' | 'number' | 'select';
    required?: boolean;
    min?: number;
    step?: string;
    maxLength?: number;
    options?: Option[];
    hint?: string;
    /** Yeni kayıtta başlangıç değeri. */
    initial?: string;
    /** Formda tam satır. */
    wide?: boolean;
};

export type DefinitionColumn<T> = {
    label: string;
    cell: (item: T) => ReactNode;
    className?: string;
};

/**
 * Tanımlamalar (ülke, şehir, ilçe, para birimi, dil, vergi) için ortak liste:
 * başlık + "Silinenler" / "Yeni" düğmeleri, tablo (ad, alanlar, kullanımda
 * anahtarı, düzenle), sağdan açılan form (silme formun altında) ve boş durum.
 * Yeni kayıt pasif açılır; durum listedeki anahtarla değişir.
 */
export function DefinitionList<T extends DefinitionItem>({
    title,
    description,
    singular,
    icon,
    items,
    columns,
    fields,
    routes,
    isDefault,
    rowActions,
    back,
}: {
    title: string;
    description: string;
    /** "vergi oranı" gibi; form başlıklarında ve onay metinlerinde. */
    singular: string;
    icon: LucideIcon;
    items: Paginated<T>;
    /** Ad sütunundan sonraki sütunlar. */
    columns: DefinitionColumn<T>[];
    fields: DefinitionField[];
    routes: {
        store: RouteDef;
        update: (item: T) => RouteDef;
        destroy: (item: T) => RouteDef;
        status: (item: T) => RouteDef;
        deleted: RouteDef;
    };
    /** Varsayılan seçili kayıt (Genel Ayarlar): rozet gösterilir. */
    isDefault?: (item: T) => boolean;
    /** Düzenle düğmesinin solunda (ör. "Şehirler"). */
    rowActions?: (item: T) => ReactNode;
    /** Üst kayda dönüş (ör. şehirlerden ülkelere). */
    back?: { label: string; href: RouteDef };
}) {
    const [editing, setEditing] = useState<T | null | undefined>(undefined);
    const [busy, setBusy] = useState<string | null>(null);

    const toggle = (item: T) =>
        router.visit(routes.status(item).url, {
            method: routes.status(item).method,
            preserveScroll: true,
            onStart: () => setBusy(item.id),
            onFinish: () => setBusy(null),
        });

    return (
        <>
            <Head title={title} />

            <Page
                inset
                title={title}
                description={description}
                actions={
                    <>
                        {back && (
                            <Button asChild variant="outline">
                                <Link href={back.href.url}>
                                    <ArrowLeft />
                                    {back.label}
                                </Link>
                            </Button>
                        )}
                        <Button asChild variant="outline">
                            <Link href={routes.deleted.url}>
                                <Archive />
                                Silinenler
                            </Link>
                        </Button>
                        <Button onClick={() => setEditing(null)}>
                            <Plus />
                            Yeni
                        </Button>
                    </>
                }
            >
                {items.data.length === 0 ? (
                    <EmptyState
                        icon={icon}
                        title={`${title} boş`}
                        description={`Henüz ${singular} eklenmemiş.`}
                    />
                ) : (
                    <TableCard>
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Ad</TableHead>
                                    {columns.map((column) => (
                                        <TableHead
                                            key={column.label}
                                            className={column.className}
                                        >
                                            {column.label}
                                        </TableHead>
                                    ))}
                                    <TableHead className="w-28">
                                        Kullanımda
                                    </TableHead>
                                    <TableHead className="w-16" />
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {items.data.map((item) => (
                                    <TableRow key={item.id}>
                                        <TableCell>
                                            <div className="flex items-center gap-2">
                                                <span className="font-medium">
                                                    {item.name}
                                                </span>
                                                {isDefault?.(item) && (
                                                    <Badge variant="secondary">
                                                        Varsayılan
                                                    </Badge>
                                                )}
                                            </div>
                                        </TableCell>
                                        {columns.map((column) => (
                                            <TableCell
                                                key={column.label}
                                                className={column.className}
                                            >
                                                {column.cell(item)}
                                            </TableCell>
                                        ))}
                                        <TableCell>
                                            <Switch
                                                size="sm"
                                                checked={
                                                    item.status === 'active'
                                                }
                                                disabled={busy === item.id}
                                                aria-label={`${item.name} kullanımda`}
                                                onCheckedChange={() =>
                                                    toggle(item)
                                                }
                                            />
                                        </TableCell>
                                        <TableCell>
                                            <div className="flex items-center justify-end gap-2">
                                                {rowActions?.(item)}
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="icon-sm"
                                                    aria-label={`${item.name} düzenle`}
                                                    onClick={() =>
                                                        setEditing(item)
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
                )}

                <DataPagination paginator={items} showRange={false} />
            </Page>

            {editing !== undefined && (
                <DefinitionSheet
                    item={editing}
                    singular={singular}
                    fields={fields}
                    routes={routes}
                    onClose={() => setEditing(undefined)}
                />
            )}
        </>
    );
}

function DefinitionSheet<T extends DefinitionItem>({
    item,
    singular,
    fields,
    routes,
    onClose,
}: {
    item: T | null;
    singular: string;
    fields: DefinitionField[];
    routes: {
        store: RouteDef;
        update: (item: T) => RouteDef;
        destroy: (item: T) => RouteDef;
    };
    onClose: () => void;
}) {
    const values = item as Record<string, unknown> | null;
    const form = useForm<Record<string, string>>({
        ...Object.fromEntries(
            fields.map((field) => {
                const value = values?.[field.name];

                return [
                    field.name,
                    value === null || value === undefined
                        ? (field.initial ?? '')
                        : String(value),
                ];
            }),
        ),
        sort_order: String(item?.sort_order ?? 0),
        // Yeni kayıt pasif açılır; durum listedeki anahtarla değişir.
        ...(item === null ? { status: 'passive' } : {}),
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.submit(item === null ? routes.store : routes.update(item), {
            preserveScroll: true,
            onSuccess: onClose,
        });
    };

    return (
        <FormSheet
            title={item ? `${item.name} düzenle` : `Yeni ${singular}`}
            description={
                item === null
                    ? 'Yeni kayıt pasif açılır; listedeki anahtarla kullanıma alın.'
                    : undefined
            }
            onSubmit={submit}
            onClose={onClose}
            processing={form.processing}
            danger={
                item && (
                    <DeleteSection
                        action={routes.destroy(item)}
                        title="Kaydı sil"
                        confirmTitle={`${item.name} silinsin mi?`}
                        description="Silinen kayıt, Silinenler sayfasından geri alınabilir."
                    />
                )
            }
        >
            <div className="grid grid-cols-2 gap-4">
                {fields.map((field, index) => (
                    <FormField
                        key={field.name}
                        label={field.label}
                        htmlFor={field.name}
                        error={form.errors[field.name]}
                        hint={field.hint}
                        required={field.required ?? true}
                        className={field.wide ? 'col-span-2' : undefined}
                    >
                        {field.type === 'select' ? (
                            <SelectInput
                                id={field.name}
                                value={form.data[field.name]}
                                onChange={(value) =>
                                    form.setData(field.name, value)
                                }
                                options={field.options ?? []}
                            />
                        ) : (
                            <Input
                                id={field.name}
                                type={field.type ?? 'text'}
                                min={field.min}
                                step={field.step}
                                maxLength={field.maxLength}
                                value={form.data[field.name]}
                                onChange={(event) =>
                                    form.setData(field.name, event.target.value)
                                }
                                autoFocus={index === 0}
                                aria-invalid={Boolean(form.errors[field.name])}
                            />
                        )}
                    </FormField>
                ))}
                <FormField
                    label="Sıra"
                    htmlFor="sort_order"
                    error={form.errors.sort_order}
                >
                    <Input
                        id="sort_order"
                        type="number"
                        min={0}
                        value={form.data.sort_order}
                        onChange={(event) =>
                            form.setData('sort_order', event.target.value)
                        }
                    />
                </FormField>
            </div>
        </FormSheet>
    );
}

/**
 * Silinen tanımlar: geri al / kalıcı sil (tüm tanım türlerinde aynı).
 */
export function DefinitionDeletedList<T extends DefinitionItem>({
    title,
    items,
    columns = [],
    routes,
}: {
    title: string;
    items: Paginated<T>;
    columns?: DefinitionColumn<T>[];
    routes: {
        back: RouteDef;
        restore: (item: T) => RouteDef;
        forceDelete: (item: T) => RouteDef;
    };
}) {
    const [busy, setBusy] = useState<string | null>(null);

    const restore = (item: T) =>
        router.visit(routes.restore(item).url, {
            method: routes.restore(item).method,
            preserveScroll: true,
            onStart: () => setBusy(item.id),
            onFinish: () => setBusy(null),
        });

    return (
        <>
            <Head title={title} />

            <Page
                inset
                title={title}
                description="Silinen kayıtları geri alın ya da kalıcı silin."
                actions={
                    <Button asChild variant="outline">
                        <Link href={routes.back.url}>
                            <ArrowLeft />
                            Listeye dön
                        </Link>
                    </Button>
                }
            >
                {items.data.length === 0 ? (
                    <EmptyState
                        icon={Archive}
                        title="Silinen kayıt yok"
                        description="Silinen kayıtlar burada geri alınabilir."
                    />
                ) : (
                    <TableCard>
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Ad</TableHead>
                                    {columns.map((column) => (
                                        <TableHead
                                            key={column.label}
                                            className={column.className}
                                        >
                                            {column.label}
                                        </TableHead>
                                    ))}
                                    <TableHead />
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {items.data.map((item) => (
                                    <TableRow key={item.id}>
                                        <TableCell className="font-medium">
                                            {item.name}
                                        </TableCell>
                                        {columns.map((column) => (
                                            <TableCell
                                                key={column.label}
                                                className={column.className}
                                            >
                                                {column.cell(item)}
                                            </TableCell>
                                        ))}
                                        <TableCell>
                                            <div className="flex justify-end gap-2">
                                                <Button
                                                    variant="outline"
                                                    size="sm"
                                                    disabled={busy === item.id}
                                                    onClick={() =>
                                                        restore(item)
                                                    }
                                                >
                                                    <RotateCcw />
                                                    Geri al
                                                </Button>
                                                <ConfirmDelete
                                                    action={routes.forceDelete(
                                                        item,
                                                    )}
                                                    title={`${item.name} kalıcı silinsin mi?`}
                                                    description="Bu işlem geri alınamaz; kayıt tamamen kaldırılır."
                                                    confirmLabel="Kalıcı sil"
                                                >
                                                    <Button
                                                        variant="destructive"
                                                        size="sm"
                                                    >
                                                        <Trash2 />
                                                        Kalıcı sil
                                                    </Button>
                                                </ConfirmDelete>
                                            </div>
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </TableCard>
                )}

                <DataPagination paginator={items} showRange={false} />
            </Page>
        </>
    );
}
