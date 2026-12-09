import { Head, router, useForm } from '@inertiajs/react';
import { Pencil, Plus, Receipt } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { DataPagination } from '@/components/data-pagination';
import { FormField, SelectInput } from '@/components/panel/form';
import { DeleteSection, FormSheet } from '@/components/panel/form-sheet';
import {
    EmptyState,
    ListFilters,
    Page,
    TableCard,
} from '@/components/panel/page';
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
import { formatMinor, minorToInput } from '@/lib/money';
import {
    destroy,
    index,
    store,
    update,
} from '@/routes/panel/settings/service/prices';
import type { Option, Paginated, ServiceItem, Status } from '@/types';

type PriceItem = {
    id: string;
    type: ServiceItem['type'];
    type_label: string;
    name: string;
    code: string | null;
    /** Kuruş, KDV hariç. */
    unit_price: number;
    tax_rate: string;
    status: Status;
    sort_order: number;
};

type Props = {
    items: Paginated<PriceItem>;
    filters: { q?: string; type?: string };
    itemTypes: Option[];
    taxRates: { options: Option[]; default: string };
};

function PriceSheet({
    item,
    itemTypes,
    taxRates,
    onClose,
}: {
    item: PriceItem | null;
    itemTypes: Option[];
    taxRates: Props['taxRates'];
    onClose: () => void;
}) {
    const form = useForm({
        type: (item?.type ?? 'labor') as ServiceItem['type'],
        name: item?.name ?? '',
        code: item?.code ?? '',
        unit_price: item ? minorToInput(item.unit_price) : '',
        tax_rate: item ? String(Number(item.tax_rate)) : taxRates.default,
        status: (item?.status ?? 'active') as Status,
        sort_order: String(item?.sort_order ?? 0),
    });

    // Kalemin oranı artık tanımlı değilse de seçili görünsün.
    const taxOptions = taxRates.options.some(
        (option) => String(option.value) === form.data.tax_rate,
    )
        ? taxRates.options
        : [
              ...taxRates.options,
              { value: form.data.tax_rate, label: `%${form.data.tax_rate}` },
          ];

    const submit = (event: FormEvent) => {
        event.preventDefault();
        const options = { preserveScroll: true, onSuccess: onClose };

        if (item) {
            form.put(update(item.id).url, options);
        } else {
            form.post(store().url, options);
        }
    };

    return (
        <FormSheet
            title={item ? 'Fiyatı düzenle' : 'Fiyat listesine ekle'}
            description="Kalem eklerken seçilir; ad, fiyat ve KDV kaleme kopyalanır. Fiyat değişse de geçmiş servis kalemleri değişmez."
            onSubmit={submit}
            onClose={onClose}
            processing={form.processing}
            danger={
                item && (
                    <DeleteSection
                        action={destroy(item.id)}
                        title="Fiyat listesinden sil"
                        confirmTitle={`${item.name} silinsin mi?`}
                        description="Listeden kalkar; bu kalemle girilmiş servis kalemleri olduğu gibi kalır."
                    />
                )
            }
        >
            <div className="grid grid-cols-2 gap-4">
                <FormField label="Tür" error={form.errors.type}>
                    <SelectInput
                        value={form.data.type}
                        onChange={(value) =>
                            form.setData('type', value as ServiceItem['type'])
                        }
                        options={itemTypes}
                    />
                </FormField>
                <FormField
                    label="Kod"
                    htmlFor="code"
                    error={form.errors.code}
                    hint="İsteğe bağlı; aramada kullanılır."
                >
                    <Input
                        id="code"
                        value={form.data.code}
                        onChange={(event) =>
                            form.setData('code', event.target.value)
                        }
                        placeholder="Ör. IS-001"
                    />
                </FormField>
            </div>

            <FormField
                label="Ad"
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
                    placeholder="Ör. Periyodik bakım, Pompa değişimi"
                    autoFocus
                    aria-invalid={Boolean(form.errors.name)}
                />
            </FormField>

            <div className="grid grid-cols-2 gap-4">
                <FormField
                    label="Birim fiyat (KDV hariç)"
                    htmlFor="unit_price"
                    error={form.errors.unit_price}
                    required
                >
                    <Input
                        id="unit_price"
                        inputMode="decimal"
                        value={form.data.unit_price}
                        onChange={(event) =>
                            form.setData('unit_price', event.target.value)
                        }
                        placeholder="0,00"
                    />
                </FormField>
                <FormField label="KDV" error={form.errors.tax_rate}>
                    <SelectInput
                        value={form.data.tax_rate}
                        onChange={(value) => form.setData('tax_rate', value)}
                        options={taxOptions}
                    />
                </FormField>
            </div>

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

/** Servis Tanımları → Fiyat Listesi (parça ve işçilik fiyatları). */
export default function Prices({ items, filters, itemTypes, taxRates }: Props) {
    const [editing, setEditing] = useState<PriceItem | null | undefined>(
        undefined,
    );
    const [q, setQ] = useState(filters.q ?? '');
    const [type, setType] = useState(filters.type ?? '');
    const filtered = (filters.q ?? '') !== '' || (filters.type ?? '') !== '';

    const search = (next: { q?: string; type?: string } = {}) =>
        router.get(
            index().url,
            {
                q: (next.q ?? q) || undefined,
                type: (next.type ?? type) || undefined,
            },
            { preserveState: true },
        );

    return (
        <>
            <Head title="Fiyat Listesi" />

            <Page
                inset
                title="Fiyat Listesi"
                description="Parça ve işçilik fiyatları. Servis kalemi eklerken listeden seçilir; ad, fiyat ve KDV kaleme gelir, gerekirse kalemde değiştirilir."
                actions={
                    <Button onClick={() => setEditing(null)}>
                        <Plus />
                        Yeni fiyat
                    </Button>
                }
            >
                <ListFilters
                    search={q}
                    onSearchChange={setQ}
                    placeholder="Ad veya kod"
                    filtered={filtered}
                    resetHref={index()}
                    onSubmit={() => search()}
                >
                    <SelectInput
                        value={type}
                        onChange={(value) => {
                            setType(value);
                            search({ type: value });
                        }}
                        options={itemTypes}
                        placeholder="Tüm türler"
                        aria-label="Tür"
                    />
                </ListFilters>

                {items.data.length === 0 ? (
                    <EmptyState
                        icon={Receipt}
                        title={
                            filtered
                                ? 'Aramaya uyan fiyat yok'
                                : 'Fiyat listesi boş'
                        }
                        description={
                            filtered
                                ? 'Farklı bir terimle arayın ya da süzgeci temizleyin.'
                                : 'Sık yaptığınız işçilikleri ve kullandığınız parçaları ekleyin; kalem eklerken tek seçimle fiyat gelir.'
                        }
                    />
                ) : (
                    <TableCard>
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Ad</TableHead>
                                    <TableHead>Tür</TableHead>
                                    <TableHead className="text-right">
                                        Birim fiyat
                                    </TableHead>
                                    <TableHead className="text-right">
                                        KDV
                                    </TableHead>
                                    <TableHead className="w-16" />
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {items.data.map((item) => (
                                    <TableRow
                                        key={item.id}
                                        className="cursor-pointer"
                                        onClick={() => setEditing(item)}
                                    >
                                        <TableCell>
                                            <div className="flex items-center gap-2">
                                                <span className="font-medium">
                                                    {item.name}
                                                </span>
                                                {item.status === 'passive' && (
                                                    <Badge variant="outline">
                                                        Pasif
                                                    </Badge>
                                                )}
                                            </div>
                                            {item.code && (
                                                <div className="text-xs text-muted-foreground">
                                                    {item.code}
                                                </div>
                                            )}
                                        </TableCell>
                                        <TableCell className="text-sm text-muted-foreground">
                                            {item.type_label}
                                        </TableCell>
                                        <TableCell className="text-right tabular-nums">
                                            {formatMinor(item.unit_price)}
                                        </TableCell>
                                        <TableCell className="text-right text-muted-foreground tabular-nums">
                                            %{Number(item.tax_rate)}
                                        </TableCell>
                                        <TableCell>
                                            <div className="flex justify-end">
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="icon-sm"
                                                    aria-label={`${item.name} düzenle`}
                                                    onClick={(event) => {
                                                        event.stopPropagation();
                                                        setEditing(item);
                                                    }}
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

                <DataPagination paginator={items} />
            </Page>

            {editing !== undefined && (
                <PriceSheet
                    item={editing}
                    itemTypes={itemTypes}
                    taxRates={taxRates}
                    onClose={() => setEditing(undefined)}
                />
            )}
        </>
    );
}

Prices.layout = {
    breadcrumbs: [{ title: 'Fiyat Listesi', href: index() }],
};
