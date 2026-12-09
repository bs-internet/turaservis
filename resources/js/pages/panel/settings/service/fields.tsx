import { Head, useForm } from '@inertiajs/react';
import { ListChecks, Pencil, Plus } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { FormField, SelectInput } from '@/components/panel/form';
import { DeleteSection, FormSheet } from '@/components/panel/form-sheet';
import { EmptyState, Page, Section } from '@/components/panel/page';
import { SearchSelect } from '@/components/search-select';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Switch } from '@/components/ui/switch';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { Textarea } from '@/components/ui/textarea';
import {
    destroy,
    index,
    store,
    update,
} from '@/routes/panel/settings/service/fields';
import type { Option, Status } from '@/types';

type Field = {
    id: string;
    entity: string;
    label: string;
    type: string;
    type_label: string;
    options: string[];
    required: boolean;
    equipment_category_id: string | null;
    category: string | null;
    show_to_customer: boolean;
    status: Status;
    sort_order: number;
    values_count: number;
};

type Entity = Option & {
    /** Alan cihaz kategorisine özel olabilir. */
    by_category: boolean;
    /** "Müşteriye göster" (fiş, takip) seçeneği var. */
    customer_visible: boolean;
};

type Props = {
    fields: Field[];
    entities: Entity[];
    types: Option[];
    categories: Option[];
};

function FieldSheet({
    field,
    entity: initialEntity,
    entities,
    types,
    categories,
    onClose,
}: {
    field: Field | null;
    entity: string;
    entities: Entity[];
    types: Option[];
    categories: Option[];
    onClose: () => void;
}) {
    const form = useForm({
        entity: field?.entity ?? initialEntity,
        label: field?.label ?? '',
        type: field?.type ?? 'text',
        options: (field?.options ?? []).join('\n'),
        required: field?.required ?? false,
        equipment_category_id: field?.equipment_category_id ?? '',
        show_to_customer: field?.show_to_customer ?? false,
        status: (field?.status ?? 'active') as Status,
        sort_order: String(field?.sort_order ?? 0),
    });
    const entity = entities.find((item) => item.value === form.data.entity);

    const submit = (event: FormEvent) => {
        event.preventDefault();
        const options = { preserveScroll: true, onSuccess: onClose };

        if (field) {
            form.put(update(field.id).url, options);
        } else {
            form.post(store().url, options);
        }
    };

    return (
        <FormSheet
            title={field ? 'Alanı düzenle' : 'Yeni alan'}
            description="Alan, seçilen formda görünür; değeri kaydın detayında yazar."
            onSubmit={submit}
            onClose={onClose}
            processing={form.processing}
            danger={
                field && (
                    <DeleteSection
                        action={destroy(field.id)}
                        title="Alanı sil"
                        confirmTitle={`${field.label} silinsin mi?`}
                        description={
                            field.values_count > 0
                                ? `Alan formlardan kalkar ve girilmiş ${field.values_count} değer de silinir.`
                                : 'Alan formlardan kalkar.'
                        }
                    />
                )
            }
        >
            <FormField label="Nereye" error={form.errors.entity} required>
                <SelectInput
                    value={form.data.entity}
                    onChange={(value) => form.setData('entity', value)}
                    options={entities}
                    disabled={field !== null}
                />
            </FormField>

            <FormField
                label="Alan adı"
                htmlFor="label"
                error={form.errors.label}
                required
            >
                <Input
                    id="label"
                    value={form.data.label}
                    onChange={(event) =>
                        form.setData('label', event.target.value)
                    }
                    placeholder="Ör. BTU, Gaz tipi, IMEI 2, Montaj adresi"
                    autoFocus
                />
            </FormField>

            <FormField
                label="Tür"
                error={form.errors.type}
                hint={
                    field && field.values_count > 0
                        ? 'Değer girilmiş alanın türü değişmez.'
                        : undefined
                }
                required
            >
                <SelectInput
                    value={form.data.type}
                    onChange={(value) => form.setData('type', value)}
                    options={types}
                    disabled={field !== null && field.values_count > 0}
                />
            </FormField>

            {form.data.type === 'select' && (
                <FormField
                    label="Seçenekler"
                    htmlFor="options"
                    error={
                        form.errors.options ??
                        Object.entries(
                            form.errors as Record<string, string | undefined>,
                        ).find(([key]) => key.startsWith('options.'))?.[1]
                    }
                    hint="Her satıra bir seçenek."
                    required
                >
                    <Textarea
                        id="options"
                        rows={4}
                        value={form.data.options}
                        onChange={(event) =>
                            form.setData('options', event.target.value)
                        }
                    />
                </FormField>
            )}

            {entity?.by_category && (
                <FormField
                    label="Kategori"
                    error={form.errors.equipment_category_id}
                    hint="Seçilirse yalnız bu kategorinin (ve alt kategorilerinin) cihazlarında çıkar. Boşsa her cihazda."
                >
                    <SearchSelect
                        value={form.data.equipment_category_id}
                        onChange={(value) =>
                            form.setData('equipment_category_id', value)
                        }
                        options={categories}
                        placeholder="Her cihazda"
                        clearable
                    />
                </FormField>
            )}

            <label className="flex cursor-pointer items-center justify-between gap-4">
                <span>
                    <span className="block text-sm font-medium">Zorunlu</span>
                    <span className="block text-xs text-muted-foreground">
                        Boş bırakılırsa kayıt kaydedilmez.
                    </span>
                </span>
                <Switch
                    checked={form.data.required}
                    onCheckedChange={(checked) =>
                        form.setData('required', checked)
                    }
                />
            </label>

            {entity?.customer_visible && (
                <label className="flex cursor-pointer items-center justify-between gap-4">
                    <span>
                        <span className="block text-sm font-medium">
                            Müşteriye göster
                        </span>
                        <span className="block text-xs text-muted-foreground">
                            Fişte, takip sayfasında ve üye alanında yazar.
                        </span>
                    </span>
                    <Switch
                        checked={form.data.show_to_customer}
                        onCheckedChange={(checked) =>
                            form.setData('show_to_customer', checked)
                        }
                    />
                </label>
            )}

            <div className="grid grid-cols-2 gap-4">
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
                <div className="grid content-start gap-2">
                    <Label htmlFor="status">Kullanımda</Label>
                    <Switch
                        id="status"
                        checked={form.data.status === 'active'}
                        onCheckedChange={(checked) =>
                            form.setData(
                                'status',
                                checked ? 'active' : 'passive',
                            )
                        }
                    />
                </div>
            </div>
        </FormSheet>
    );
}

/** Servis Tanımları → Özel Alanlar. */
export default function CustomFields({
    fields,
    entities,
    types,
    categories,
}: Props) {
    // undefined: kapalı; { field: null }: yeni alan (varlığı seçili).
    const [editing, setEditing] = useState<
        { field: Field | null; entity: string } | undefined
    >(undefined);

    return (
        <>
            <Head title="Özel Alanlar" />

            <Page
                inset
                title="Özel Alanlar"
                description="Müşteri, cihaz ve servis formlarına kendi alanlarınızı ekleyin. Cihaz ve servis alanı kategoriye özel olabilir (ör. Klima → BTU)."
                actions={
                    <Button
                        onClick={() =>
                            setEditing({
                                field: null,
                                entity: entities[0]?.value ?? 'customer',
                            })
                        }
                    >
                        <Plus />
                        Yeni alan
                    </Button>
                }
            >
                {fields.length === 0 ? (
                    <EmptyState
                        icon={ListChecks}
                        title="Özel alan yok"
                        description="İşinize özel bilgileri (BTU, IMEI 2, montaj adresi…) formlara alan olarak ekleyin."
                    />
                ) : (
                    entities.map((entity) => {
                        const rows = fields.filter(
                            (field) => field.entity === entity.value,
                        );

                        return (
                            <Section
                                key={entity.value}
                                title={entity.label}
                                flush
                                actions={
                                    <Button
                                        variant="ghost"
                                        size="sm"
                                        onClick={() =>
                                            setEditing({
                                                field: null,
                                                entity: entity.value,
                                            })
                                        }
                                    >
                                        <Plus />
                                        Alan ekle
                                    </Button>
                                }
                            >
                                {rows.length === 0 ? (
                                    <p className="px-4 py-3.5 text-sm text-muted-foreground md:px-5">
                                        Alan yok.
                                    </p>
                                ) : (
                                    <Table>
                                        <TableHeader>
                                            <TableRow>
                                                <TableHead>Alan</TableHead>
                                                <TableHead>Tür</TableHead>
                                                {entity.by_category && (
                                                    <TableHead>
                                                        Kategori
                                                    </TableHead>
                                                )}
                                                <TableHead className="w-16" />
                                            </TableRow>
                                        </TableHeader>
                                        <TableBody>
                                            {rows.map((field) => (
                                                <TableRow key={field.id}>
                                                    <TableCell>
                                                        <div className="flex flex-wrap items-center gap-2">
                                                            <span className="font-medium">
                                                                {field.label}
                                                            </span>
                                                            {field.required && (
                                                                <Badge variant="secondary">
                                                                    Zorunlu
                                                                </Badge>
                                                            )}
                                                            {field.show_to_customer && (
                                                                <Badge variant="outline">
                                                                    Müşteri
                                                                    görür
                                                                </Badge>
                                                            )}
                                                            {field.status ===
                                                                'passive' && (
                                                                <Badge variant="outline">
                                                                    Pasif
                                                                </Badge>
                                                            )}
                                                        </div>
                                                    </TableCell>
                                                    <TableCell className="text-sm text-muted-foreground">
                                                        {field.type_label}
                                                    </TableCell>
                                                    {entity.by_category && (
                                                        <TableCell className="text-sm text-muted-foreground">
                                                            {field.category ??
                                                                'Her cihaz'}
                                                        </TableCell>
                                                    )}
                                                    <TableCell>
                                                        <div className="flex justify-end">
                                                            <Button
                                                                type="button"
                                                                variant="ghost"
                                                                size="icon-sm"
                                                                aria-label={`${field.label} düzenle`}
                                                                onClick={() =>
                                                                    setEditing({
                                                                        field,
                                                                        entity: field.entity,
                                                                    })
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
                                )}
                            </Section>
                        );
                    })
                )}
            </Page>

            {editing !== undefined && (
                <FieldSheet
                    field={editing.field}
                    entity={editing.entity}
                    entities={entities}
                    types={types}
                    categories={categories}
                    onClose={() => setEditing(undefined)}
                />
            )}
        </>
    );
}

CustomFields.layout = {
    breadcrumbs: [{ title: 'Özel Alanlar', href: index() }],
};
