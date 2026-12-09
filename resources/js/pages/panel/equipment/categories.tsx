import { Head, Link, useForm } from '@inertiajs/react';
import { CornerDownRight, FolderTree, Pencil, Plus } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { EquipmentSection } from '@/components/panel/equipment-section';
import { FormField, SelectInput } from '@/components/panel/form';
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
import { index as equipmentIndex } from '@/routes/panel/equipment';
import {
    destroy,
    index,
    store,
    update,
} from '@/routes/panel/equipment/categories';
import type { Status } from '@/types';

type Category = {
    id: string;
    parent_id: string | null;
    name: string;
    status: Status;
    sort_order: number;
    equipment_count: number;
};

type Props = {
    categories: (Category & { children: Category[] })[];
};

type Editing =
    | { mode: 'create'; parentId: string | null }
    | { mode: 'edit'; category: Category };

function CategorySheet({
    editing,
    parents,
    onClose,
}: {
    editing: Editing;
    parents: Category[];
    onClose: () => void;
}) {
    const category = editing.mode === 'edit' ? editing.category : null;
    const form = useForm({
        parent_id:
            category?.parent_id ??
            (editing.mode === 'create' ? (editing.parentId ?? '') : ''),
        name: category?.name ?? '',
        status: (category?.status ?? 'active') as Status,
        sort_order: String(category?.sort_order ?? 0),
    });

    // Alt kategorisi olan kategori başka birinin altına taşınamaz (iki seviye).
    const parentOptions = parents
        .filter((parent) => parent.id !== category?.id)
        .map((parent) => ({ value: parent.id, label: parent.name }));

    const submit = (event: FormEvent) => {
        event.preventDefault();

        const options = { preserveScroll: true, onSuccess: onClose };

        if (category !== null) {
            form.put(update(category.id).url, options);
        } else {
            form.post(store().url, options);
        }
    };

    return (
        <FormSheet
            title={category ? 'Kategoriyi düzenle' : 'Yeni kategori'}
            description="Kategoriler iki seviyelidir: Klima › Split klima."
            onSubmit={submit}
            onClose={onClose}
            processing={form.processing}
            danger={
                category && (
                    <DeleteSection
                        action={destroy(category.id)}
                        title="Kategoriyi sil"
                        confirmTitle={`${category.name} silinsin mi?`}
                        description="Cihaz kaydı ya da alt kategorisi olan kategori silinmez; kullanımdan kaldırmak için pasifleştirin."
                    />
                )
            }
        >
            <FormField
                label="Kategori adı"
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

            <FormField
                label="Üst kategori"
                htmlFor="parent_id"
                error={form.errors.parent_id}
            >
                <SelectInput
                    id="parent_id"
                    value={form.data.parent_id}
                    onChange={(value) => form.setData('parent_id', value)}
                    options={parentOptions}
                    placeholder="Yok (ana kategori)"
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

function CategoryRow({
    category,
    child = false,
    onEdit,
    onAddChild,
}: {
    category: Category;
    child?: boolean;
    onEdit: (category: Category) => void;
    onAddChild?: (category: Category) => void;
}) {
    return (
        <li className="flex items-center gap-3 px-4 py-2.5">
            <div className="flex min-w-0 flex-1 items-center gap-2">
                {child && (
                    <CornerDownRight className="ml-2 size-4 shrink-0 text-muted-foreground" />
                )}
                <span className={child ? 'text-sm' : 'text-sm font-medium'}>
                    {category.name}
                </span>
                {category.status === 'passive' && (
                    <Badge variant="outline">Pasif</Badge>
                )}
                {/* Cihazlar listesine bu kategoriyle süzülmüş olarak gider. */}
                {category.equipment_count > 0 && (
                    <Link
                        href={equipmentIndex({
                            query: { category: category.id },
                        })}
                        className="text-xs text-muted-foreground tabular-nums underline-offset-4 hover:text-foreground hover:underline"
                    >
                        {category.equipment_count} cihaz
                    </Link>
                )}
            </div>
            <div className="flex shrink-0 items-center gap-1">
                {onAddChild && (
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        onClick={() => onAddChild(category)}
                    >
                        <Plus />
                        Alt kategori
                    </Button>
                )}
                <Button
                    type="button"
                    variant="ghost"
                    size="icon-sm"
                    aria-label={`${category.name} düzenle`}
                    onClick={() => onEdit(category)}
                >
                    <Pencil />
                </Button>
            </div>
        </li>
    );
}

export default function Categories({ categories }: Props) {
    const [editing, setEditing] = useState<Editing | null>(null);

    return (
        <>
            <Head title="Cihaz kategorileri" />

            <EquipmentSection
                description="Servis verdiğiniz cihaz türleri; servis kaydında ve cihaz kartında seçilir."
                actions={
                    <Button
                        onClick={() =>
                            setEditing({ mode: 'create', parentId: null })
                        }
                    >
                        <Plus />
                        Yeni kategori
                    </Button>
                }
            >
                {categories.length === 0 ? (
                    <Empty className="border">
                        <EmptyHeader>
                            <EmptyMedia variant="icon">
                                <FolderTree />
                            </EmptyMedia>
                            <EmptyTitle>Kategori yok</EmptyTitle>
                            <EmptyDescription>
                                Servis verdiğiniz cihaz türlerini ekleyin: Beyaz
                                eşya, Klima, Kombi…
                            </EmptyDescription>
                        </EmptyHeader>
                    </Empty>
                ) : (
                    <ul className="divide-y rounded-xl border bg-card">
                        {categories.map((parent) => (
                            <li key={parent.id}>
                                <ul className="divide-y">
                                    <CategoryRow
                                        category={parent}
                                        onEdit={(category) =>
                                            setEditing({
                                                mode: 'edit',
                                                category,
                                            })
                                        }
                                        onAddChild={(category) =>
                                            setEditing({
                                                mode: 'create',
                                                parentId: category.id,
                                            })
                                        }
                                    />
                                    {parent.children.map((child) => (
                                        <CategoryRow
                                            key={child.id}
                                            category={child}
                                            child
                                            onEdit={(category) =>
                                                setEditing({
                                                    mode: 'edit',
                                                    category,
                                                })
                                            }
                                        />
                                    ))}
                                </ul>
                            </li>
                        ))}
                    </ul>
                )}
            </EquipmentSection>

            {editing && (
                <CategorySheet
                    editing={editing}
                    parents={categories.filter(
                        (parent) =>
                            editing.mode === 'create' ||
                            parent.children.length === 0 ||
                            parent.id !== editing.category.id,
                    )}
                    onClose={() => setEditing(null)}
                />
            )}
        </>
    );
}

Categories.layout = {
    breadcrumbs: [{ title: 'Kategoriler', href: index() }],
};
