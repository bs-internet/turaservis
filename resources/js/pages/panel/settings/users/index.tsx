import { Head, Link, router } from '@inertiajs/react';
import { Plus, UserCog } from 'lucide-react';
import { useState } from 'react';
import { DataPagination } from '@/components/data-pagination';
import {
    EmptyState,
    ListFilters,
    Page,
    TableCard,
} from '@/components/panel/page';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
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
import { usePanelAuth } from '@/hooks/use-panel-auth';
import { useCan, useIsSuperAdmin } from '@/hooks/use-permissions';
import { formatDateTime } from '@/lib/format';
import { edit as profileEdit } from '@/routes/panel/profile';
import { create, index, show } from '@/routes/panel/settings/users';
import type { Paginated, PanelUser } from '@/types';

type Props = {
    users: Paginated<PanelUser>;
    filters: {
        q?: string;
    };
};

function initials(name: string): string {
    return name
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part[0])
        .join('')
        .toLocaleUpperCase('tr-TR');
}

const STATUS: Record<
    string,
    { label: string; variant: 'secondary' | 'outline' | 'destructive' }
> = {
    active: { label: 'Aktif', variant: 'secondary' },
    passive: { label: 'Pasif', variant: 'destructive' },
    draft: { label: 'Kısıtlı', variant: 'outline' },
};

export default function Users({ users, filters }: Props) {
    const { user: authUser } = usePanelAuth();
    const canCreate = useCan('panel.settings.users.create');
    const superAdmin = useIsSuperAdmin();
    const [q, setQ] = useState(filters.q ?? '');
    const filtered = (filters.q ?? '') !== '';

    const hrefOf = (user: PanelUser) =>
        authUser?.id === user.id ? profileEdit() : show(user);

    return (
        <>
            <Head title="Kullanıcılar" />

            <Page
                inset
                title="Kullanıcılar"
                description="Panele giren çalışanlar: görevleri, erişim durumları ve son girişleri."
                actions={
                    (canCreate || superAdmin) && (
                        <Button asChild>
                            <Link href={create()}>
                                <Plus />
                                Yeni kullanıcı
                            </Link>
                        </Button>
                    )
                }
            >
                <ListFilters
                    search={q}
                    onSearchChange={setQ}
                    placeholder="Ad veya e-posta"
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

                {users.data.length === 0 ? (
                    <EmptyState
                        icon={UserCog}
                        title={
                            filtered
                                ? 'Aramaya uyan kullanıcı yok'
                                : 'Henüz kullanıcı yok'
                        }
                        description={
                            filtered
                                ? 'Farklı bir terimle arayın ya da süzgeci temizleyin.'
                                : 'Çalışanlarınızı ekleyip görev verin.'
                        }
                    />
                ) : (
                    <TableCard>
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Kullanıcı</TableHead>
                                    <TableHead>Görev</TableHead>
                                    <TableHead>Durum</TableHead>
                                    <TableHead>Son giriş</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {users.data.map((user) => {
                                    const status = STATUS[user.status] ?? {
                                        label: String(user.status),
                                        variant: 'outline' as const,
                                    };

                                    return (
                                        <TableRow
                                            key={user.id}
                                            className="cursor-pointer"
                                            onClick={() =>
                                                router.visit(hrefOf(user))
                                            }
                                        >
                                            <TableCell>
                                                <div className="flex min-w-0 items-center gap-3">
                                                    <Avatar className="size-8">
                                                        <AvatarFallback className="text-xs">
                                                            {initials(
                                                                user.name,
                                                            )}
                                                        </AvatarFallback>
                                                    </Avatar>
                                                    <div className="min-w-0">
                                                        <Link
                                                            href={hrefOf(user)}
                                                            className="font-medium hover:underline"
                                                            onClick={(event) =>
                                                                event.stopPropagation()
                                                            }
                                                        >
                                                            {user.name}
                                                        </Link>
                                                        {authUser?.id ===
                                                            user.id && (
                                                            <span className="ml-2 text-xs text-muted-foreground">
                                                                (siz)
                                                            </span>
                                                        )}
                                                        <div className="truncate text-xs text-muted-foreground">
                                                            {user.email}
                                                        </div>
                                                    </div>
                                                </div>
                                            </TableCell>
                                            <TableCell className="text-sm">
                                                {user.roles?.[0] ?? (
                                                    <span className="text-muted-foreground">
                                                        Görevsiz
                                                    </span>
                                                )}
                                            </TableCell>
                                            <TableCell>
                                                <Badge variant={status.variant}>
                                                    {status.label}
                                                </Badge>
                                            </TableCell>
                                            <TableCell className="text-sm text-muted-foreground">
                                                {user.last_login_at
                                                    ? formatDateTime(
                                                          String(
                                                              user.last_login_at,
                                                          ),
                                                      )
                                                    : '-'}
                                            </TableCell>
                                        </TableRow>
                                    );
                                })}
                            </TableBody>
                        </Table>
                    </TableCard>
                )}

                <DataPagination paginator={users} />
            </Page>
        </>
    );
}

Users.layout = {
    breadcrumbs: [{ title: 'Kullanıcılar', href: index() }],
};
