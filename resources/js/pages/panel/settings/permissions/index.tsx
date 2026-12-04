import { Head, Link, useForm } from '@inertiajs/react';
import { Archive, KeyRound, Pencil, Plus, Radar } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import PermissionsController from '@/actions/App/Http/Controllers/Panel/Settings/Permissions/PermissionsController';
import { FormField } from '@/components/panel/form';
import { DeleteSection, FormSheet } from '@/components/panel/form-sheet';
import { EmptyState, Page, Section } from '@/components/panel/page';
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
import {
    deleted as deletedRoute,
    discover as discoverRoute,
    index,
} from '@/routes/panel/settings/permissions';
import type { Permission } from '@/types';

type Props = {
    groups: Record<string, Permission[]>;
};

export default function PermissionsIndex({ groups }: Props) {
    const [editing, setEditing] = useState<Permission | null>(null);
    const [creating, setCreating] = useState(false);

    return (
        <>
            <Head title="Yetkiler" />

            <Page
                inset
                title="Yetkiler"
                description="Görevlere verilebilen yetkiler; grup ve etiketleri ekranda nasıl görüneceklerini belirler."
                actions={
                    <>
                        <Button asChild variant="outline">
                            <Link href={deletedRoute().url}>
                                <Archive />
                                Silinenler
                            </Link>
                        </Button>
                        <Button asChild variant="outline">
                            <Link href={discoverRoute().url}>
                                <Radar />
                                Rotalardan keşfet
                            </Link>
                        </Button>
                        <Button onClick={() => setCreating(true)}>
                            <Plus />
                            Yeni yetki
                        </Button>
                    </>
                }
            >
                {Object.keys(groups).length === 0 ? (
                    <EmptyState
                        icon={KeyRound}
                        title="Henüz yetki yok"
                        description="“Rotalardan keşfet” ile panel ekranlarının yetkilerini toplu ekleyin ya da “Yeni yetki” ile tek tek tanımlayın."
                    />
                ) : (
                    Object.entries(groups).map(([group, items]) => (
                        <Section key={group} title={group} flush>
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Etiket</TableHead>
                                        <TableHead>Yetki adı</TableHead>
                                        <TableHead className="w-24 text-right">
                                            Görev
                                        </TableHead>
                                        <TableHead className="w-16" />
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {items.map((item) => (
                                        <TableRow key={item.uuid}>
                                            <TableCell>
                                                {item.label ?? (
                                                    <span className="text-muted-foreground">
                                                        (etiket yok)
                                                    </span>
                                                )}
                                            </TableCell>
                                            <TableCell className="font-mono text-xs text-muted-foreground">
                                                {item.name}
                                            </TableCell>
                                            <TableCell className="text-right tabular-nums">
                                                {item.roles_count}
                                            </TableCell>
                                            <TableCell>
                                                <div className="flex justify-end">
                                                    <Button
                                                        variant="ghost"
                                                        size="icon-sm"
                                                        onClick={() =>
                                                            setEditing(item)
                                                        }
                                                        aria-label={`${item.name} düzenle`}
                                                    >
                                                        <Pencil />
                                                    </Button>
                                                </div>
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        </Section>
                    ))
                )}
            </Page>

            {creating && (
                <PermissionSheet
                    mode="create"
                    onClose={() => setCreating(false)}
                />
            )}

            {editing && (
                <PermissionSheet
                    mode="edit"
                    permission={editing}
                    onClose={() => setEditing(null)}
                />
            )}
        </>
    );
}

type SheetProps =
    | { mode: 'create'; onClose: () => void }
    | { mode: 'edit'; permission: Permission; onClose: () => void };

function PermissionSheet(props: SheetProps) {
    const isEdit = props.mode === 'edit';
    const permission = isEdit ? props.permission : null;

    const { data, setData, processing, errors, post, put, reset } = useForm(
        permission
            ? {
                  name: permission.name,
                  group: permission.group ?? '',
                  label: permission.label ?? '',
              }
            : { name: '', group: '', label: '' },
    );

    function submit(event: FormEvent) {
        event.preventDefault();

        const options = {
            preserveScroll: true,
            onSuccess: () => {
                reset();
                props.onClose();
            },
        };

        if (permission) {
            put(
                PermissionsController.update({ permission: permission.uuid })
                    .url,
                options,
            );
        } else {
            post(PermissionsController.store().url, options);
        }
    }

    return (
        <FormSheet
            title={isEdit ? 'Yetkiyi düzenle' : 'Yeni yetki'}
            description={
                isEdit
                    ? 'Grup ve etiket yalnız ekranda gösterim içindir; yetki adı değiştirilemez.'
                    : 'Bir ekrana bağlı yetki için “Rotalardan keşfet”i kullanın.'
            }
            onSubmit={submit}
            onClose={props.onClose}
            processing={processing}
            danger={
                permission && (
                    <DeleteSection
                        action={PermissionsController.destroy({
                            permission: permission.uuid,
                        })}
                        title="Yetkiyi sil"
                        confirmTitle={`${permission.name} yetkisi silinsin mi?`}
                        description={
                            permission.roles_count > 0
                                ? `Yetki ${permission.roles_count} görevden kaldırılır. Silinenler sayfasından geri alınabilir.`
                                : 'Silinen yetki, Silinenler sayfasından geri alınabilir.'
                        }
                    />
                )
            }
        >
            <FormField
                label="Yetki adı"
                htmlFor="name"
                error={errors.name}
                required
            >
                <Input
                    id="name"
                    value={data.name}
                    onChange={(event) => setData('name', event.target.value)}
                    disabled={isEdit}
                    placeholder="panel.tools.definitions.units.index"
                    className="font-mono"
                />
            </FormField>
            <FormField label="Grup" htmlFor="group" error={errors.group}>
                <Input
                    id="group"
                    value={data.group}
                    onChange={(event) => setData('group', event.target.value)}
                    placeholder="Tanımlamalar / Birimler"
                />
            </FormField>
            <FormField label="Etiket" htmlFor="label" error={errors.label}>
                <Input
                    id="label"
                    value={data.label}
                    onChange={(event) => setData('label', event.target.value)}
                    placeholder="Listele"
                />
            </FormField>
        </FormSheet>
    );
}

PermissionsIndex.layout = {
    breadcrumbs: [{ title: 'Yetkiler', href: index() }],
};
