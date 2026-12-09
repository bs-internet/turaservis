import { Head, Link, router } from '@inertiajs/react';
import { ClipboardCheck, Contact, Plus } from 'lucide-react';
import { DataPagination } from '@/components/data-pagination';
import {
    ExtensionCells,
    ExtensionFilters,
    ExtensionHeads,
    extensionQuery,
} from '@/components/panel/list-extensions';
import { LiveSearch } from '@/components/panel/live-search';
import { Page } from '@/components/panel/page';
import { StatusDot } from '@/components/panel/status-pill';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Empty,
    EmptyDescription,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
} from '@/components/ui/empty';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { cn } from '@/lib/utils';
import { create, index, show } from '@/routes/panel/members';
import { create as createService } from '@/routes/panel/service';
import type {
    Customer,
    ListExtensions,
    Option,
    Paginated,
    RowExtensions,
} from '@/types';

type Props = {
    users: Paginated<Customer>;
    filters: { q: string; type: string; access: string };
    types: Option[];
    tabCounts: {
        all: number;
        individual: number;
        corporate: number;
        member: number;
    };
    extensions?: ListExtensions;
    rowExtensions?: RowExtensions;
};

type Tab = {
    code: string;
    name: string;
    count: number;
    /** Servisler'deki durum noktası gibi (Tümü'de yok). */
    color: string;
    /** Sekmenin istediği süzgeç. */
    query: { type?: string; access?: string };
};

/** Müşteriler: Servisler listesiyle aynı düzen (bantta arama, altında sekmeler). */
export default function CustomersIndex({
    users,
    filters,
    types,
    tabCounts,
    extensions,
    rowExtensions,
}: Props) {
    const tabItems: Tab[] = [
        {
            code: 'all',
            name: 'Tümü',
            color: '',
            count: tabCounts.all,
            query: {},
        },
        ...types.map((type) => ({
            code: type.value,
            name: type.label,
            color: type.value === 'corporate' ? 'violet' : 'sky',
            count: tabCounts[type.value as 'individual' | 'corporate'] ?? 0,
            query: { type: type.value },
        })),
        {
            code: 'member',
            name: 'Üyeliği açık',
            color: 'emerald',
            count: tabCounts.member,
            query: { access: 'yes' },
        },
    ];

    const activeTab =
        filters.access === 'yes'
            ? 'member'
            : filters.type !== ''
              ? filters.type
              : 'all';

    const go = (query: Tab['query'], term = filters.q, done?: () => void) =>
        router.get(
            index().url,
            {
                ...query,
                q: term || undefined,
                ...extensionQuery(extensions),
            },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
                onFinish: done,
            },
        );

    const currentQuery =
        tabItems.find((tab) => tab.code === activeTab)?.query ?? {};

    return (
        <>
            <Head title="Müşteriler" />

            <Page
                title="Müşteriler"
                description="Servis verdiğiniz kişi ve firmalar; üye alanına yalnız üyeliği açık olanlar girer."
                actions={
                    <>
                        <LiveSearch
                            value={filters.q}
                            placeholder="Ad, telefon, e-posta ya da vergi no"
                            onSearch={(term, done) =>
                                go(currentQuery, term, done)
                            }
                        />
                        <Button asChild>
                            <Link href={create()}>
                                <Plus />
                                Yeni müşteri
                            </Link>
                        </Button>
                    </>
                }
                tabs={
                    <div className="-mx-4 flex [scrollbar-width:none] gap-1 overflow-x-auto px-4 md:mx-0 md:px-0 [&::-webkit-scrollbar]:hidden">
                        {tabItems.map((tab) => (
                            <button
                                key={tab.code}
                                type="button"
                                onClick={() => go(tab.query)}
                                className={cn(
                                    'relative flex h-11 items-center gap-2 px-3 text-sm whitespace-nowrap',
                                    activeTab === tab.code
                                        ? 'font-semibold text-foreground'
                                        : 'font-medium text-muted-foreground hover:text-foreground',
                                )}
                            >
                                {/* Etkin sekmenin alt çizgisi. */}
                                {activeTab === tab.code && (
                                    <span
                                        aria-hidden
                                        className="absolute inset-x-3 -bottom-px h-0.5 rounded-full bg-primary"
                                    />
                                )}
                                {tab.color && <StatusDot color={tab.color} />}
                                {tab.name}
                                <span className="rounded-full bg-card px-1.5 text-xs tabular-nums shadow-xs">
                                    {tab.count}
                                </span>
                            </button>
                        ))}
                    </div>
                }
            >
                <ExtensionFilters extensions={extensions} />

                {users.data.length === 0 ? (
                    <Empty className="border">
                        <EmptyHeader>
                            <EmptyMedia variant="icon">
                                <Contact />
                            </EmptyMedia>
                            <EmptyTitle>Müşteri yok</EmptyTitle>
                            <EmptyDescription>
                                Bu süzgece uyan müşteri bulunmuyor.
                            </EmptyDescription>
                        </EmptyHeader>
                    </Empty>
                ) : (
                    <div className="flex flex-col gap-4">
                        {/* Telefonda kart listesi; geniş ekranda tablo. */}
                        <ul className="flex flex-col gap-2.5 md:hidden">
                            {users.data.map((customer) => (
                                <li
                                    key={customer.id}
                                    className="rounded-xl border bg-card"
                                >
                                    <Link
                                        href={show(customer.id)}
                                        className="block p-4 active:bg-accent/60"
                                    >
                                        <div className="flex items-center justify-between gap-2">
                                            <span className="truncate font-semibold">
                                                {customer.name}
                                            </span>
                                            {customer.app_access_at && (
                                                <Badge variant="secondary">
                                                    Üye
                                                </Badge>
                                            )}
                                        </div>
                                        <div className="mt-1 truncate text-sm text-muted-foreground tabular-nums">
                                            {customer.phone_display ??
                                                customer.email ??
                                                '-'}
                                        </div>
                                        <div className="mt-3 flex items-center justify-between text-xs text-muted-foreground">
                                            <span>{customer.type_label}</span>
                                            <span>
                                                {[
                                                    customer.district,
                                                    customer.city,
                                                ]
                                                    .filter(Boolean)
                                                    .join(', ')}
                                            </span>
                                        </div>
                                    </Link>
                                </li>
                            ))}
                        </ul>

                        <div className="hidden overflow-hidden rounded-xl border bg-card md:block">
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Müşteri</TableHead>
                                        <TableHead>İletişim</TableHead>
                                        <TableHead>Konum</TableHead>
                                        <ExtensionHeads
                                            extensions={extensions}
                                        />
                                        <TableHead className="w-0" />
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {users.data.map((customer) => (
                                        <TableRow
                                            key={customer.id}
                                            className="cursor-pointer"
                                            onClick={() =>
                                                router.visit(show(customer.id))
                                            }
                                        >
                                            <TableCell>
                                                <Link
                                                    href={show(customer.id)}
                                                    className="font-medium hover:underline"
                                                    onClick={(event) =>
                                                        event.stopPropagation()
                                                    }
                                                >
                                                    {customer.name}
                                                </Link>
                                                <div className="text-xs text-muted-foreground">
                                                    {customer.type_label}
                                                </div>
                                            </TableCell>
                                            <TableCell>
                                                <div className="text-sm tabular-nums">
                                                    {customer.phone_display ??
                                                        '-'}
                                                </div>
                                                {customer.email && (
                                                    <div className="text-xs text-muted-foreground">
                                                        {customer.email}
                                                    </div>
                                                )}
                                            </TableCell>
                                            <TableCell className="text-sm text-muted-foreground">
                                                {[
                                                    customer.district,
                                                    customer.city,
                                                ]
                                                    .filter(Boolean)
                                                    .join(', ') || '-'}
                                            </TableCell>
                                            <ExtensionCells
                                                target="customer"
                                                id={customer.id}
                                                extensions={extensions}
                                                rows={rowExtensions}
                                            />
                                            <TableCell
                                                className="text-right"
                                                onClick={(event) =>
                                                    event.stopPropagation()
                                                }
                                            >
                                                {customer.account_id && (
                                                    <Button
                                                        variant="ghost"
                                                        size="icon"
                                                        title="Servis kaydı aç"
                                                        aria-label={`${customer.name} için servis kaydı aç`}
                                                        asChild
                                                    >
                                                        <Link
                                                            href={createService(
                                                                {
                                                                    query: {
                                                                        customer:
                                                                            customer.account_id,
                                                                    },
                                                                },
                                                            )}
                                                        >
                                                            <ClipboardCheck />
                                                        </Link>
                                                    </Button>
                                                )}
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        </div>

                        <DataPagination paginator={users} />
                    </div>
                )}
            </Page>
        </>
    );
}

CustomersIndex.layout = {
    breadcrumbs: [{ title: 'Müşteriler', href: index() }],
};
