import { Head, useForm } from '@inertiajs/react';
import { Pencil, Plus } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { FormField, SelectInput } from '@/components/panel/form';
import { DeleteSection, FormSheet } from '@/components/panel/form-sheet';
import { Section } from '@/components/panel/page';
import { ServiceTotalsCard } from '@/components/service/record-cards';
import { ServiceRecordShell } from '@/components/service/record-shell';
import type { ServiceRecordPageProps } from '@/components/service/record-shell';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Table,
    TableBody,
    TableCell,
    TableFooter,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { FormExtensionSlot } from '@/lib/extensions';
import type { ExtensionValues } from '@/lib/extensions';
import { formatMinor, inputToMinor, minorToInput } from '@/lib/money';
import { index } from '@/routes/panel/service';
import {
    destroy as destroyItem,
    store as storeItem,
    update as updateItem,
} from '@/routes/panel/service/items';
import type { Option, ServiceItem } from '@/types';

type Props = ServiceRecordPageProps & {
    itemTypes: Option[];
    taxRates: { options: Option[]; default: string };
    /** Kalem girilemiyorsa nedeni (ServiceTransitions::itemBlocker). */
    itemBlocker: string | null;
};

function ItemSheet({
    recordId,
    item,
    itemTypes,
    taxRates,
    onClose,
}: {
    recordId: string;
    item: ServiceItem | null;
    itemTypes: Option[];
    taxRates: Props['taxRates'];
    onClose: () => void;
}) {
    const form = useForm<{
        type: ServiceItem['type'];
        description: string;
        quantity: string;
        unit_price: string;
        tax_rate: string;
        extensions: ExtensionValues;
    }>({
        type: item?.type ?? 'labor',
        description: item?.description ?? '',
        quantity: item ? String(Number(item.quantity)) : '1',
        unit_price: item ? minorToInput(item.unit_price) : '',
        tax_rate: item ? String(Number(item.tax_rate)) : taxRates.default,
        extensions: {},
    });

    const subtotal = Math.round(
        Number(form.data.quantity.replace(',', '.') || 0) *
            inputToMinor(form.data.unit_price),
    );
    const total =
        subtotal + Math.round((subtotal * Number(form.data.tax_rate)) / 100);

    const submit = (event: FormEvent) => {
        event.preventDefault();
        const options = { preserveScroll: true, onSuccess: onClose };

        if (item) {
            form.put(
                updateItem({ record: recordId, item: item.id }).url,
                options,
            );
        } else {
            form.post(storeItem(recordId).url, options);
        }
    };

    return (
        <FormSheet
            title={item ? 'Kalemi düzenle' : 'Kalem ekle'}
            description="Fiyatlar KDV hariç girilir; KDV oranı satırda saklanır."
            onSubmit={submit}
            onClose={onClose}
            processing={form.processing}
            danger={
                item && (
                    <DeleteSection
                        action={destroyItem({
                            record: recordId,
                            item: item.id,
                        })}
                        title="Kalemi sil"
                        confirmTitle="Kalem silinsin mi?"
                        description={`${item.description} kalemi kayıttan çıkarılır; toplamlar yeniden hesaplanır.`}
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
                <FormField label="KDV" error={form.errors.tax_rate}>
                    <SelectInput
                        value={form.data.tax_rate}
                        onChange={(value) => form.setData('tax_rate', value)}
                        options={taxRates.options}
                    />
                </FormField>
            </div>
            <FormField
                label="Açıklama"
                htmlFor="description"
                error={form.errors.description}
                required
            >
                <Input
                    id="description"
                    value={form.data.description}
                    onChange={(event) =>
                        form.setData('description', event.target.value)
                    }
                    autoFocus
                    placeholder="Örn. Pompa değişimi"
                />
            </FormField>
            <div className="grid grid-cols-2 gap-4">
                <FormField
                    label="Adet"
                    htmlFor="quantity"
                    error={form.errors.quantity}
                >
                    <Input
                        id="quantity"
                        inputMode="decimal"
                        value={form.data.quantity}
                        onChange={(event) =>
                            form.setData('quantity', event.target.value)
                        }
                    />
                </FormField>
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
            </div>
            <p className="text-right text-sm text-muted-foreground">
                Satır toplamı (KDV dahil):{' '}
                <span className="font-medium text-foreground tabular-nums">
                    {formatMinor(total)}
                </span>
            </p>
            <FormExtensionSlot
                name="service.item.fields"
                values={form.data.extensions}
                onChange={(next) => form.setData('extensions', next)}
                errors={form.errors}
                context={{ recordId, item }}
                fields={{
                    type: form.data.type,
                    description: form.data.description,
                    quantity: form.data.quantity,
                    unit_price: form.data.unit_price,
                    tax_rate: form.data.tax_rate,
                }}
                setField={(key, value) =>
                    form.setData((data) => ({ ...data, [key]: value }))
                }
            />
        </FormSheet>
    );
}

type OpenSheet = { kind: 'item'; item: ServiceItem | null } | null;

/** Servis kaydı · Servis işlemleri sekmesi (işçilik ve parçalar). */
export default function ServiceCharges({
    record: { data: record },
    itemTypes,
    taxRates,
    itemBlocker,
    ...shell
}: Props) {
    const [sheet, setSheet] = useState<OpenSheet>(null);
    const closed = record.is_closed === true;
    // Kalemler yalnız iş sürerken değişir (İşlemde ya da modül durumları).
    const editable = itemBlocker === null;
    const close = () => setSheet(null);

    return (
        <>
            <Head title={`${record.number} · Servis işlemleri`} />

            <ServiceRecordShell record={record} {...shell}>
                <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
                    <div className="flex min-w-0 flex-col gap-6">
                        <Section
                            title="Servis işlemleri"
                            description="Fiyatlar KDV hariç."
                            actions={
                                editable && (
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        onClick={() =>
                                            setSheet({
                                                kind: 'item',
                                                item: null,
                                            })
                                        }
                                    >
                                        <Plus />
                                        Kalem ekle
                                    </Button>
                                )
                            }
                        >
                            {!editable && !closed && (
                                <p className="mb-3 rounded-lg bg-muted/50 p-3 text-sm text-muted-foreground">
                                    {itemBlocker}
                                </p>
                            )}
                            {record.items.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    Henüz kalem yok. Yapılan işçiliği ve takılan
                                    parçaları ekleyin.
                                </p>
                            ) : (
                                <Table>
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead>Açıklama</TableHead>
                                            <TableHead className="text-right">
                                                Adet
                                            </TableHead>
                                            <TableHead className="text-right">
                                                Birim
                                            </TableHead>
                                            <TableHead className="text-right">
                                                KDV
                                            </TableHead>
                                            <TableHead className="text-right">
                                                Toplam
                                            </TableHead>
                                            {editable && (
                                                <TableHead className="w-12" />
                                            )}
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {record.items.map((item) => (
                                            <TableRow key={item.id}>
                                                <TableCell>
                                                    <div className="font-medium">
                                                        {item.description}
                                                    </div>
                                                    <div className="text-xs text-muted-foreground">
                                                        {item.type_label}
                                                    </div>
                                                </TableCell>
                                                <TableCell className="text-right tabular-nums">
                                                    {Number(
                                                        item.quantity,
                                                    ).toLocaleString('tr-TR')}
                                                </TableCell>
                                                <TableCell className="text-right tabular-nums">
                                                    {formatMinor(
                                                        item.unit_price,
                                                    )}
                                                </TableCell>
                                                <TableCell className="text-right text-muted-foreground tabular-nums">
                                                    %{Number(item.tax_rate)}
                                                </TableCell>
                                                <TableCell className="text-right font-medium tabular-nums">
                                                    {formatMinor(
                                                        item.line_total,
                                                    )}
                                                </TableCell>
                                                {editable && (
                                                    <TableCell>
                                                        <div className="flex justify-end">
                                                            <Button
                                                                variant="ghost"
                                                                size="icon-sm"
                                                                aria-label="Kalemi düzenle"
                                                                onClick={() =>
                                                                    setSheet({
                                                                        kind: 'item',
                                                                        item,
                                                                    })
                                                                }
                                                            >
                                                                <Pencil />
                                                            </Button>
                                                        </div>
                                                    </TableCell>
                                                )}
                                            </TableRow>
                                        ))}
                                    </TableBody>
                                    <TableFooter>
                                        <TableRow>
                                            <TableCell
                                                colSpan={4}
                                                className="text-right"
                                            >
                                                Genel toplam (KDV dahil)
                                            </TableCell>
                                            <TableCell className="text-right tabular-nums">
                                                {formatMinor(record.total)}
                                            </TableCell>
                                            {editable && <TableCell />}
                                        </TableRow>
                                    </TableFooter>
                                </Table>
                            )}
                        </Section>
                    </div>

                    <aside className="flex flex-col gap-6">
                        <ServiceTotalsCard record={record} />
                    </aside>
                </div>
            </ServiceRecordShell>

            {sheet?.kind === 'item' && (
                <ItemSheet
                    recordId={record.id}
                    item={sheet.item}
                    itemTypes={itemTypes}
                    taxRates={taxRates}
                    onClose={close}
                />
            )}
        </>
    );
}

ServiceCharges.layout = {
    breadcrumbs: [{ title: 'Servisler', href: index() }],
};
