import { Head, useForm } from '@inertiajs/react';
import { Package, Pencil, Plus } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { EquipmentSection } from '@/components/panel/equipment-section';
import { FormField } from '@/components/panel/form';
import { DeleteSection, FormSheet } from '@/components/panel/form-sheet';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Empty,
    EmptyDescription,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
} from '@/components/ui/empty';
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
import {
    destroy,
    index,
    store,
    update,
} from '@/routes/panel/equipment/accessories';
import type { Status } from '@/types';

type Accessory = {
    id: string;
    name: string;
    status: Status;
    sort_order: number;
};

type Props = {
    accessories: Accessory[];
};

function AccessorySheet({
    accessory,
    onClose,
}: {
    accessory: Accessory | null;
    onClose: () => void;
}) {
    const form = useForm({
        name: accessory?.name ?? '',
        status: (accessory?.status ?? 'active') as Status,
        sort_order: String(accessory?.sort_order ?? 0),
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();

        const options = { preserveScroll: true, onSuccess: onClose };

        if (accessory !== null) {
            form.put(update(accessory.id).url, options);
        } else {
            form.post(store().url, options);
        }
    };

    return (
        <FormSheet
            title={accessory ? 'Aksesuarı düzenle' : 'Yeni aksesuar'}
            description="Servis kaydında aksesuar yazılırken önerilir."
            onSubmit={submit}
            onClose={onClose}
            processing={form.processing}
            danger={
                accessory && (
                    <DeleteSection
                        action={destroy(accessory.id)}
                        title="Aksesuarı sil"
                        confirmTitle={`${accessory.name} silinsin mi?`}
                        description="Aksesuar öneriden kalkar; geçmiş servis kayıtlarındaki ad değişmez."
                    />
                )
            }
        >
            <FormField
                label="Aksesuar adı"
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

export default function Accessories({ accessories }: Props) {
    const [editing, setEditing] = useState<Accessory | null | undefined>(
        undefined,
    );

    return (
        <>
            <Head title="Aksesuarlar" />

            <EquipmentSection
                description="Cihazla birlikte bırakılanlar (şarj aleti, kablo, çanta…). Servis kaydında yazılırken önerilir; kayıtta yeni yazılan ad buraya eklenir."
                actions={
                    <Button onClick={() => setEditing(null)}>
                        <Plus />
                        Yeni aksesuar
                    </Button>
                }
            >
                {accessories.length === 0 ? (
                    <Empty className="border">
                        <EmptyHeader>
                            <EmptyMedia variant="icon">
                                <Package />
                            </EmptyMedia>
                            <EmptyTitle>Aksesuar yok</EmptyTitle>
                            <EmptyDescription>
                                Cihazla birlikte bırakılan aksesuarları ekleyin.
                            </EmptyDescription>
                        </EmptyHeader>
                    </Empty>
                ) : (
                    <div className="overflow-hidden rounded-xl border bg-card">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Aksesuar</TableHead>
                                    <TableHead className="w-16" />
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {accessories.map((accessory) => (
                                    <TableRow key={accessory.id}>
                                        <TableCell>
                                            <div className="flex items-center gap-2">
                                                <span className="font-medium">
                                                    {accessory.name}
                                                </span>
                                                {accessory.status ===
                                                    'passive' && (
                                                    <Badge variant="outline">
                                                        Pasif
                                                    </Badge>
                                                )}
                                            </div>
                                        </TableCell>
                                        <TableCell>
                                            <div className="flex justify-end">
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="icon-sm"
                                                    aria-label={`${accessory.name} düzenle`}
                                                    onClick={() =>
                                                        setEditing(accessory)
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
                    </div>
                )}
            </EquipmentSection>

            {editing !== undefined && (
                <AccessorySheet
                    accessory={editing}
                    onClose={() => setEditing(undefined)}
                />
            )}
        </>
    );
}

Accessories.layout = {
    breadcrumbs: [{ title: 'Aksesuarlar', href: index() }],
};
