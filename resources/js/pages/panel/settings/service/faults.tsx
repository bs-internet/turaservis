import { Head, useForm } from '@inertiajs/react';
import { ClipboardList, Pencil, Plus } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { FormField } from '@/components/panel/form';
import { DeleteSection, FormSheet } from '@/components/panel/form-sheet';
import { EmptyState, Page, TableCard } from '@/components/panel/page';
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
import * as checkRoutes from '@/routes/panel/settings/service/checks';
import * as damageRoutes from '@/routes/panel/settings/service/damages';
import * as faultRoutes from '@/routes/panel/settings/service/faults';
import type { Option, Status } from '@/types';

type Fault = {
    id: string;
    name: string;
    equipment_category_id: string | null;
    category: string | null;
    status: Status;
    sort_order: number;
};

type Kind = 'fault' | 'damage' | 'check';

type Props = {
    kind: Kind;
    faults: Fault[];
    categories: Option[];
};

/** Sayfanın türe göre metinleri ve rotaları. */
const KINDS = {
    fault: {
        title: 'Tanımlı Arızalar',
        noun: 'Arıza',
        description:
            'Servis kaydı açılırken müşterinin anlatımına ek olarak buradan seçilir. Kategoriye özel arıza yalnız o kategorinin cihazlarında çıkar.',
        placeholder: 'Ör. Ekran kırık, Şarj olmuyor',
        sheet: 'Servis kaydı açılırken seçilir; fişte ve takip sayfasında görünür.',
        empty: 'Sık gelen arızaları ekleyin; kayıt açılırken tek dokunuşla seçilir.',
        routes: faultRoutes,
    },
    damage: {
        title: 'Tanımlı Hasarlar',
        noun: 'Hasar',
        description:
            'Kayıt açılırken cihazın kabuldeki hâli için seçilir ve fişe basılır (teslimde "bu çizik zaten vardı" sorusunun cevabı). Kategoriye özel olabilir.',
        placeholder: 'Ör. Ekran çizik, Kasa ezik, Kapak kırık',
        sheet: 'Kayıt açılırken cihazın hâli için seçilir; fişte görünür.',
        empty: 'Sık görülen hasarları ekleyin; kabulde tek dokunuşla işaretlenir.',
        routes: damageRoutes,
    },
    check: {
        title: 'Teslim Öncesi Kontrol',
        noun: 'Kontrol maddesi',
        description:
            'Kayıt "Hazır"a geçerken bu maddeler sorulur; hepsi işaretlenmeden Hazır\'a geçilmez ve işaretlenenler kayda yazılır. Kategoriye özel madde yalnız o kategorinin cihazlarında sorulur. Madde yoksa hiçbir şey sorulmaz.',
        placeholder: 'Ör. Su kaçağı yok, Test çalıştırması yapıldı',
        sheet: 'Kayıt "Hazır"a geçerken işaretlenir; kayıtta görünür.',
        empty: 'Cihazı teslime hazır saymadan önce yapılan kontrolleri ekleyin; Hazır düğmesinde sorulur.',
        routes: checkRoutes,
    },
} as const;

function FaultSheet({
    kind,
    fault,
    categories,
    onClose,
}: {
    kind: Kind;
    fault: Fault | null;
    categories: Option[];
    onClose: () => void;
}) {
    const text = KINDS[kind];
    const { destroy, store, update } = text.routes;
    const form = useForm({
        name: fault?.name ?? '',
        equipment_category_id: fault?.equipment_category_id ?? '',
        status: (fault?.status ?? 'active') as Status,
        sort_order: String(fault?.sort_order ?? 0),
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();

        const options = { preserveScroll: true, onSuccess: onClose };

        if (fault !== null) {
            form.put(update(fault.id).url, options);
        } else {
            form.post(store().url, options);
        }
    };

    return (
        <FormSheet
            title={
                fault
                    ? `${text.noun} düzenle`
                    : `Yeni ${text.noun.toLocaleLowerCase('tr')}`
            }
            description={text.sheet}
            onSubmit={submit}
            onClose={onClose}
            processing={form.processing}
            danger={
                fault && (
                    <DeleteSection
                        action={destroy(fault.id)}
                        title={`${text.noun} sil`}
                        confirmTitle={`${fault.name} silinsin mi?`}
                        description="Listeden kalkar; geçmiş servis kayıtlarındaki ad değişmez."
                    />
                )
            }
        >
            <FormField
                label={`${text.noun} adı`}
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
                    placeholder={text.placeholder}
                    autoFocus
                    aria-invalid={Boolean(form.errors.name)}
                />
            </FormField>

            <FormField
                label="Kategori"
                htmlFor="equipment_category_id"
                error={form.errors.equipment_category_id}
                hint="Seçilirse yalnız bu kategorideki (ve alt kategorilerindeki) cihazlarda önerilir. Boşsa her cihazda."
            >
                <SearchSelect
                    id="equipment_category_id"
                    value={form.data.equipment_category_id}
                    onChange={(value) =>
                        form.setData('equipment_category_id', value)
                    }
                    options={categories}
                    placeholder="Her cihazda"
                    clearable
                />
            </FormField>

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

/** Servis Tanımları → Tanımlı Arızalar / Tanımlı Hasarlar. */
export default function Faults({ kind, faults, categories }: Props) {
    const text = KINDS[kind];
    const [editing, setEditing] = useState<Fault | null | undefined>(undefined);

    return (
        <>
            <Head title={text.title} />

            <Page
                inset
                title={text.title}
                description={text.description}
                actions={
                    <Button onClick={() => setEditing(null)}>
                        <Plus />
                        Yeni {text.noun.toLocaleLowerCase('tr')}
                    </Button>
                }
            >
                {faults.length === 0 ? (
                    <EmptyState
                        icon={ClipboardList}
                        title={`${text.title} boş`}
                        description={text.empty}
                    />
                ) : (
                    <TableCard>
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>{text.noun}</TableHead>
                                    <TableHead>Kategori</TableHead>
                                    <TableHead className="w-16" />
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {faults.map((fault) => (
                                    <TableRow key={fault.id}>
                                        <TableCell>
                                            <div className="flex items-center gap-2">
                                                <span className="font-medium">
                                                    {fault.name}
                                                </span>
                                                {fault.status === 'passive' && (
                                                    <Badge variant="outline">
                                                        Pasif
                                                    </Badge>
                                                )}
                                            </div>
                                        </TableCell>
                                        <TableCell className="text-sm text-muted-foreground">
                                            {fault.category ?? 'Her cihaz'}
                                        </TableCell>
                                        <TableCell>
                                            <div className="flex justify-end">
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="icon-sm"
                                                    aria-label={`${fault.name} düzenle`}
                                                    onClick={() =>
                                                        setEditing(fault)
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
            </Page>

            {editing !== undefined && (
                <FaultSheet
                    kind={kind}
                    fault={editing}
                    categories={categories}
                    onClose={() => setEditing(undefined)}
                />
            )}
        </>
    );
}

Faults.layout = (props: Props) => ({
    breadcrumbs: [
        {
            title: KINDS[props.kind].title,
            href: KINDS[props.kind].routes.index(),
        },
    ],
});
