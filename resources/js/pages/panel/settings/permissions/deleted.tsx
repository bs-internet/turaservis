import { Head, Link, router } from '@inertiajs/react';
import { Archive, ArrowLeft, RotateCcw, Trash2 } from 'lucide-react';
import PermissionsController from '@/actions/App/Http/Controllers/Panel/Settings/Permissions/PermissionsController';
import { ConfirmDelete } from '@/components/confirm-delete';
import { EmptyState, Page, Section } from '@/components/panel/page';
import { Button } from '@/components/ui/button';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import {
    deleted,
    index as permissionsIndex,
} from '@/routes/panel/settings/permissions';
import type { Permission } from '@/types';

type Props = {
    groups: Record<string, Permission[]>;
};

export default function PermissionsDeleted({ groups }: Props) {
    return (
        <>
            <Head title="Silinen Yetkiler" />

            <Page
                inset
                title="Silinen Yetkiler"
                description="Silinen yetkileri geri alın ya da kalıcı silin."
                actions={
                    <Button asChild variant="outline">
                        <Link href={permissionsIndex().url}>
                            <ArrowLeft />
                            Listeye dön
                        </Link>
                    </Button>
                }
            >
                {Object.keys(groups).length === 0 ? (
                    <EmptyState
                        icon={Archive}
                        title="Silinen yetki yok"
                        description="Silinen yetkiler burada geri alınabilir."
                    />
                ) : (
                    Object.entries(groups).map(([group, items]) => (
                        <Section key={group} title={group} flush>
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Etiket</TableHead>
                                        <TableHead>Yetki adı</TableHead>
                                        <TableHead />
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
                                            <TableCell>
                                                <div className="flex justify-end gap-2">
                                                    <Button
                                                        variant="outline"
                                                        size="sm"
                                                        onClick={() =>
                                                            router.patch(
                                                                PermissionsController.restore(
                                                                    {
                                                                        permission:
                                                                            item.uuid,
                                                                    },
                                                                ).url,
                                                                undefined,
                                                                {
                                                                    preserveScroll: true,
                                                                },
                                                            )
                                                        }
                                                    >
                                                        <RotateCcw />
                                                        Geri al
                                                    </Button>
                                                    <ConfirmDelete
                                                        action={PermissionsController.forceDelete(
                                                            {
                                                                permission:
                                                                    item.uuid,
                                                            },
                                                        )}
                                                        title={`${item.name} kalıcı silinsin mi?`}
                                                        description={
                                                            item.roles_count > 0
                                                                ? `Yetki ${item.roles_count} görevden de kaldırılır. Bu işlem geri alınamaz.`
                                                                : 'Bu işlem geri alınamaz.'
                                                        }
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
                        </Section>
                    ))
                )}
            </Page>
        </>
    );
}

PermissionsDeleted.layout = {
    breadcrumbs: [{ title: 'Silinen Yetkiler', href: deleted() }],
};
