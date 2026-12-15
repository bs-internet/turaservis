import { Head, useForm } from '@inertiajs/react';
import { Pencil, Plus } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { FormField, SelectInput } from '@/components/panel/form';
import { DeleteSection, FormSheet } from '@/components/panel/form-sheet';
import { Section } from '@/components/panel/page';
import { SearchSelect } from '@/components/search-select';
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
import { cn } from '@/lib/utils';
import { index } from '@/routes/panel/service';
import {
    destroy as destroyItem,
    store as storeItem,
    update as updateItem,
} from '@/routes/panel/service/items';
import type { Option, ServiceItem } from '@/types';

/** Fiyat listesinden seçilebilen kalem (PriceList::options). */
type PriceOption = {
    value: string;
    label: string;
    type: ServiceItem['type'];
    name: string;
    code: string | null;
    /** Kuruş, KDV hariç. */
    unit_price: number;
    tax_rate: string;
};

type Props = ServiceRecordPageProps & {
    itemTypes: Option[];
    priceItems: PriceOption[];
    taxRates: { options: Option[]; default: string };
    /** Kalem girilemiyorsa nedeni (ServiceTransitions::itemBlocker). */
    itemBlocker: string | null;
    /** Modül alanlarının kalem bazında başlangıç değerleri (service.item.form.values). */
    itemExtensions: Record<string, ExtensionValues>;
};

function ItemSheet({
    recordId,
    item,
    itemTypes,
    priceItems,
    taxRates,
    initialExtensions,
    onClose,
}: {
    recordId: string;
    item: ServiceItem | null;
    itemTypes: Option[];
    priceItems: PriceOption[];
    taxRates: Props['taxRates'];
    initialExtensions: ExtensionValues;
    onClose: () => void;
}) {
    const form = useForm<{
        price_item_id: string;
        type: ServiceItem['type'];
        description: string;
        quantity: string;
        unit_price: string;
        tax_rate: string;
        extensions: ExtensionValues;
    }>({
        price_item_id: item?.price_item_id ?? '',
        type: item?.type ?? 'labor',
        description: item?.description ?? '',
        quantity: item ? String(Number(item.quantity)) : '1',
        unit_price: item ? minorToInput(item.unit_price) : '',
        tax_rate: item ? String(Number(item.tax_rate)) : taxRates.default,
        extensions: initialExtensions,
    });

    const subtotal = Math.round(
        Number(form.data.quantity.replace(',', '.') || 0) *
            inputToMinor(form.data.unit_price),
    );
    const total =
        subtotal + Math.round((subtotal * Number(form.data.tax_rate)) / 100);

    // Listedeki oran artık tanımlı değilse de seçili görünsün.
    const taxOptions = taxRates.options.some(
        (option) => String(option.value) === form.data.tax_rate,
    )
        ? taxRates.options
        : [
              ...taxRates.options,
              { value: form.data.tax_rate, label: `%${form.data.tax_rate}` },
          ];

    // Düzenlenen kalemin kaynağı listede yoksa (pasif / silinmiş) seçili
    // değer boş görünmesin diye adıyla eklenir.
    const priceOptions =
        form.data.price_item_id !== '' &&
        !priceItems.some((option) => option.value === form.data.price_item_id)
            ? [
                  ...priceItems,
                  {
                      value: form.data.price_item_id,
                      label: `${item?.description ?? ''} (listede yok)`,
                  },
              ]
            : priceItems;

    const choosePrice = (id: string) => {
        const chosen = priceItems.find((option) => option.value === id);

        if (!chosen) {
            form.setData('price_item_id', '');

            return;
        }

        form.setData((data) => ({
            ...data,
            price_item_id: chosen.value,
            type: chosen.type,
            description: chosen.name,
            unit_price: minorToInput(chosen.unit_price),
            tax_rate: String(Number(chosen.tax_rate)),
        }));
    };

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
            {priceOptions.length > 0 && (
                <FormField
                    label="Fiyat listesinden seç"
                    error={form.errors.price_item_id}
                    hint="Ad, fiyat ve KDV kaleme gelir; gerekirse aşağıda değiştirin."
                >
                    <SearchSelect
                        value={form.data.price_item_id}
                        onChange={choosePrice}
                        options={priceOptions}
                        placeholder="Elle gir"
                        searchPlaceholder="Ad ya da kod…"
                        clearable
                    />
                </FormField>
            )}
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
                        options={taxOptions}
                    />
                </FormField>
            </div>
            {/* Modül alanları açıklamanın üstünde: seçilen fiyat listesi kalemine
                göre (fields.price_item_id) ek bilgi gösterir, ör. depoda stok. */}
            <FormExtensionSlot
                name="service.item.fields"
                values={form.data.extensions}
                onChange={(next) => form.setData('extensions', next)}
                errors={form.errors}
                context={{ recordId, item }}
                fields={{
                    price_item_id: form.data.price_item_id,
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
        </FormSheet>
    );
}

type OpenSheet = { kind: 'item'; item: ServiceItem | null } | null;

/** Servis kaydı · Servis işlemleri sekmesi (işçilik ve parçalar). */
export default function ServiceCharges({
    record: { data: record },
    itemTypes,
    priceItems,
    taxRates,
    itemBlocker,
    itemExtensions,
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
                                                        {item.note &&
                                                            ` · ${item.note}`}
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
                                                <TableCell
                                                    className={cn(
                                                        'text-right font-medium tabular-nums',
                                                        item.free &&
                                                            'text-muted-foreground line-through',
                                                    )}
                                                >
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
                                        {record.deduction && (
                                            <>
                                                <TableRow>
                                                    <TableCell
                                                        colSpan={4}
                                                        className="text-right font-normal text-muted-foreground"
                                                    >
                                                        {record.deduction.label}
                                                    </TableCell>
                                                    <TableCell className="text-right font-normal text-muted-foreground tabular-nums">
                                                        {formatMinor(
                                                            -record.deduction
                                                                .amount,
                                                        )}
                                                    </TableCell>
                                                    {editable && <TableCell />}
                                                </TableRow>
                                                <TableRow>
                                                    <TableCell
                                                        colSpan={4}
                                                        className="text-right"
                                                    >
                                                        Müşterinin ödeyeceği
                                                    </TableCell>
                                                    <TableCell className="text-right tabular-nums">
                                                        {formatMinor(
                                                            record.payable,
                                                        )}
                                                    </TableCell>
                                                    {editable && <TableCell />}
                                                </TableRow>
                                            </>
                                        )}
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
                    priceItems={priceItems}
                    taxRates={taxRates}
                    initialExtensions={
                        (sheet.item && itemExtensions[sheet.item.id]) || {}
                    }
                    onClose={close}
                />
            )}
        </>
    );
}

ServiceCharges.layout = {
    breadcrumbs: [{ title: 'Servisler', href: index() }],
};
