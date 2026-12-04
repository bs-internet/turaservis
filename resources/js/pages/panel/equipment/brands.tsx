import { Head, Link, useForm } from '@inertiajs/react';
import { Pencil, Plus, Tags } from 'lucide-react';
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
import { index as equipmentIndex } from '@/routes/panel/equipment';
import { destroy, index, store, update } from '@/routes/panel/equipment/brands';
import type { Status } from '@/types';

type Brand = {
    id: string;
    name: string;
    status: Status;
    sort_order: number;
    equipment_count: number;
};

type Props = {
    brands: Brand[];
};

function BrandSheet({
    brand,
    onClose,
}: {
    brand: Brand | null;
    onClose: () => void;
}) {
    const form = useForm({
        name: brand?.name ?? '',
        status: (brand?.status ?? 'active') as Status,
        sort_order: String(brand?.sort_order ?? 0),
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();

        const options = { preserveScroll: true, onSuccess: onClose };

        if (brand !== null) {
            form.put(update(brand.id).url, options);
        } else {
            form.post(store().url, options);
        }
    };

    return (
        <FormSheet
            title={brand ? 'Markayı düzenle' : 'Yeni marka'}
            description="Servis kaydında ve cihaz kartında seçilir."
            onSubmit={submit}
            onClose={onClose}
            processing={form.processing}
            danger={
                brand && (
                    <DeleteSection
                        action={destroy(brand.id)}
                        title="Markayı sil"
                        confirmTitle={`${brand.name} silinsin mi?`}
                        description="Cihaz kaydı olan marka silinmez; kullanımdan kaldırmak için pasifleştirin."
                    />
                )
            }
        >
            <FormField
                label="Marka adı"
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

export default function Brands({ brands }: Props) {
    const [editing, setEditing] = useState<Brand | null | undefined>(undefined);

    return (
        <>
            <Head title="Markalar" />

            <EquipmentSection
                description="Servis verdiğiniz cihazların markaları; servis kaydında ve cihaz kartında seçilir."
                actions={
                    <Button onClick={() => setEditing(null)}>
                        <Plus />
                        Yeni marka
                    </Button>
                }
            >
                {brands.length === 0 ? (
                    <Empty className="border">
                        <EmptyHeader>
                            <EmptyMedia variant="icon">
                                <Tags />
                            </EmptyMedia>
                            <EmptyTitle>Marka yok</EmptyTitle>
                            <EmptyDescription>
                                Servis verdiğiniz cihazların markalarını
                                ekleyin.
                            </EmptyDescription>
                        </EmptyHeader>
                    </Empty>
                ) : (
                    <div className="overflow-hidden rounded-xl border bg-card">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Marka</TableHead>
                                    <TableHead className="text-right">
                                        Cihaz
                                    </TableHead>
                                    <TableHead className="w-16" />
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {brands.map((brand) => (
                                    <TableRow key={brand.id}>
                                        <TableCell>
                                            <div className="flex items-center gap-2">
                                                <span className="font-medium">
                                                    {brand.name}
                                                </span>
                                                {brand.status === 'passive' && (
                                                    <Badge variant="outline">
                                                        Pasif
                                                    </Badge>
                                                )}
                                            </div>
                                        </TableCell>
                                        <TableCell className="text-right tabular-nums">
                                            {/* Cihazlar listesine bu markayla süzülmüş olarak gider. */}
                                            {brand.equipment_count > 0 ? (
                                                <Link
                                                    href={equipmentIndex({
                                                        query: {
                                                            brand: brand.id,
                                                        },
                                                    })}
                                                    className="underline-offset-4 hover:underline"
                                                >
                                                    {brand.equipment_count}
                                                </Link>
                                            ) : (
                                                <span className="text-muted-foreground">
                                                    0
                                                </span>
                                            )}
                                        </TableCell>
                                        <TableCell>
                                            <div className="flex justify-end">
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="icon-sm"
                                                    aria-label={`${brand.name} düzenle`}
                                                    onClick={() =>
                                                        setEditing(brand)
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
                <BrandSheet
                    brand={editing}
                    onClose={() => setEditing(undefined)}
                />
            )}
        </>
    );
}

Brands.layout = {
    breadcrumbs: [{ title: 'Markalar', href: index() }],
};
