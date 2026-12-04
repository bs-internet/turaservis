import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft, CircleCheck, Plus } from 'lucide-react';
import { useState } from 'react';
import PermissionsController from '@/actions/App/Http/Controllers/Panel/Settings/Permissions/PermissionsController';
import { EmptyState, Page, TableCard } from '@/components/panel/page';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Spinner } from '@/components/ui/spinner';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import {
    discover,
    index as permissionsIndex,
} from '@/routes/panel/settings/permissions';
import type { DiscoverableRoute } from '@/types';

type Props = {
    routes: DiscoverableRoute[];
};

export default function PermissionsDiscover({ routes }: Props) {
    const [selected, setSelected] = useState<Set<string>>(new Set());
    const [processing, setProcessing] = useState(false);
    const allSelected = routes.length > 0 && selected.size === routes.length;

    const toggle = (name: string) =>
        setSelected((prev) => {
            const next = new Set(prev);

            if (next.has(name)) {
                next.delete(name);
            } else {
                next.add(name);
            }

            return next;
        });

    const toggleAll = () =>
        setSelected(
            allSelected ? new Set() : new Set(routes.map((r) => r.name)),
        );

    const submit = () => {
        if (selected.size === 0) {
            return;
        }

        setProcessing(true);
        router.post(
            PermissionsController.bulkStore().url,
            { names: Array.from(selected) },
            {
                preserveScroll: true,
                onFinish: () => setProcessing(false),
            },
        );
    };

    return (
        <>
            <Head title="Rotalardan Keşfet" />

            <Page
                inset
                title="Rotalardan Keşfet"
                description="Henüz yetkisi tanımlanmamış panel ekranları. Seçtiklerinizi yetki olarak ekleyin; grup ve etiket ekran adından türetilir, sonra düzenleyebilirsiniz."
                actions={
                    <Button asChild variant="outline">
                        <Link href={permissionsIndex().url}>
                            <ArrowLeft />
                            Listeye dön
                        </Link>
                    </Button>
                }
            >
                {routes.length === 0 ? (
                    <EmptyState
                        icon={CircleCheck}
                        title="Eklenecek ekran yok"
                        description="Bütün panel ekranlarının yetkisi tanımlı."
                    />
                ) : (
                    <>
                        <TableCard>
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead className="w-12">
                                            <Checkbox
                                                checked={allSelected}
                                                onCheckedChange={toggleAll}
                                                aria-label={
                                                    allSelected
                                                        ? 'Tümünü kaldır'
                                                        : 'Tümünü seç'
                                                }
                                            />
                                        </TableHead>
                                        <TableHead>Rota adı</TableHead>
                                        <TableHead>Önerilen grup</TableHead>
                                        <TableHead>Önerilen etiket</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {routes.map((route) => (
                                        <TableRow
                                            key={route.name}
                                            className="cursor-pointer"
                                            onClick={() => toggle(route.name)}
                                        >
                                            <TableCell>
                                                <Checkbox
                                                    checked={selected.has(
                                                        route.name,
                                                    )}
                                                    onClick={(event) =>
                                                        event.stopPropagation()
                                                    }
                                                    onCheckedChange={() =>
                                                        toggle(route.name)
                                                    }
                                                />
                                            </TableCell>
                                            <TableCell className="font-mono text-xs">
                                                {route.name}
                                            </TableCell>
                                            <TableCell className="text-sm text-muted-foreground">
                                                {route.suggested_group}
                                            </TableCell>
                                            <TableCell className="text-sm text-muted-foreground">
                                                {route.suggested_label}
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        </TableCard>

                        <div className="flex flex-wrap items-center justify-end gap-3">
                            <p className="text-sm text-muted-foreground">
                                {selected.size} / {routes.length} seçili
                            </p>
                            <Button
                                onClick={submit}
                                disabled={processing || selected.size === 0}
                            >
                                {processing ? <Spinner /> : <Plus />}
                                Seçilenleri ekle
                            </Button>
                        </div>
                    </>
                )}
            </Page>
        </>
    );
}

PermissionsDiscover.layout = {
    breadcrumbs: [{ title: 'Rotalardan Keşfet', href: discover() }],
};
