import { Head, Link, router } from '@inertiajs/react';
import { Plus, ShieldCheck } from 'lucide-react';
import { useState } from 'react';
import { DataPagination } from '@/components/data-pagination';
import {
    EmptyState,
    ListFilters,
    Page,
    TableCard,
} from '@/components/panel/page';
import { Badge } from '@/components/ui/badge';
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
    create as createRole,
    index,
    show,
} from '@/routes/panel/settings/roles';
import type { Paginated, RoleItem } from '@/types';

type Props = {
    roles: Paginated<RoleItem>;
    filters: {
        q?: string;
    };
};

export default function Roles({ roles, filters }: Props) {
    const [q, setQ] = useState(filters.q ?? '');
    const filtered = (filters.q ?? '') !== '';

    return (
        <>
            <Head title="Görevler" />

            <Page
                inset
                title="Görevler"
                description="Çalışanların görevleri ve her görevin yapabildikleri (yetkiler)."
                actions={
                    <Button asChild>
                        <Link href={createRole()}>
                            <Plus />
                            Yeni görev
                        </Link>
                    </Button>
                }
            >
                <ListFilters
                    search={q}
                    onSearchChange={setQ}
                    placeholder="Görev adı"
                    filtered={filtered}
                    resetHref={index()}
                    onSubmit={() =>
                        router.get(
                            index().url,
                            { q: q || undefined },
                            { preserveState: true },
                        )
                    }
                />

                {roles.data.length === 0 ? (
                    <EmptyState
                        icon={ShieldCheck}
                        title={
                            filtered
                                ? 'Aramaya uyan görev yok'
                                : 'Henüz görev yok'
                        }
                        description={
                            filtered
                                ? 'Farklı bir terimle arayın ya da süzgeci temizleyin.'
                                : 'Çalışanlara vereceğiniz görevleri oluşturun.'
                        }
                    />
                ) : (
                    <TableCard>
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Görev</TableHead>
                                    <TableHead className="text-right">
                                        Yetki
                                    </TableHead>
                                    <TableHead className="text-right">
                                        Kullanıcı
                                    </TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {roles.data.map((role) => (
                                    <TableRow
                                        key={role.uuid}
                                        className="cursor-pointer"
                                        onClick={() =>
                                            router.visit(show(role.uuid))
                                        }
                                    >
                                        <TableCell>
                                            <div className="flex flex-wrap items-center gap-2">
                                                <Link
                                                    href={show(role.uuid)}
                                                    className="font-medium hover:underline"
                                                    onClick={(event) =>
                                                        event.stopPropagation()
                                                    }
                                                >
                                                    {role.name}
                                                </Link>
                                                {role.is_system && (
                                                    <Badge variant="secondary">
                                                        Sistem
                                                    </Badge>
                                                )}
                                            </div>
                                        </TableCell>
                                        <TableCell className="text-right tabular-nums">
                                            {role.permissions_count}
                                        </TableCell>
                                        <TableCell className="text-right tabular-nums">
                                            {role.users_count}
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </TableCard>
                )}

                <DataPagination paginator={roles} />
            </Page>
        </>
    );
}

Roles.layout = {
    breadcrumbs: [{ title: 'Görevler', href: index() }],
};
