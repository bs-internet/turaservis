import { Head, Link, router } from '@inertiajs/react';
import { ClipboardCheck, Printer, Wrench } from 'lucide-react';
import { useState } from 'react';
import { DataPagination } from '@/components/data-pagination';
import {
    ExtensionCells,
    ExtensionFilters,
    ExtensionHeads,
    extensionQuery,
} from '@/components/panel/list-extensions';
import { LiveSearch } from '@/components/panel/live-search';
import { Page } from '@/components/panel/page';
import { ScanIntakeDialog } from '@/components/panel/scan-intake';
import { StatusDot, StatusPill } from '@/components/panel/status-pill';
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
import { formatDate } from '@/lib/format';
import { formatMinor } from '@/lib/money';
import { cn } from '@/lib/utils';
import { index, receipt, show } from '@/routes/panel/service';
import type {
    ListExtensions,
    Paginated,
    RowExtensions,
    ServiceRecordListItem,
    ServiceStatusRef,
} from '@/types';

type Props = {
    records: Paginated<ServiceRecordListItem>;
    filters: { q: string; status: string };
    tabs: (ServiceStatusRef & { count: number })[];
    openCount: number;
    extensions?: ListExtensions;
    rowExtensions?: RowExtensions;
};

export default function ServiceIndex({
    records,
    filters,
    tabs,
    openCount,
    extensions,
    rowExtensions,
}: Props) {
    const [intakeOpen, setIntakeOpen] = useState(false);

    // "İşleme al" listede değil, kayıt detayında (record-shell) yapılır.
    const go = (status: string, term = filters.q, done?: () => void) =>
        router.get(
            index().url,
            { status, q: term || undefined, ...extensionQuery(extensions) },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
                onFinish: done,
            },
        );

    const tabItems = [
        { code: 'active', name: 'Serviste', color: '', count: openCount },
        ...tabs,
        {
            code: 'all',
            name: 'Tümü',
            color: '',
            count: tabs.reduce((sum, tab) => sum + tab.count, 0),
        },
    ];

    return (
        <>
            <Head title="Servisler" />

            <Page
                title="Servisler"
                description="Servise gelen cihazların kayıtları; sekmelerle aşamalara göre süzün."
                actions={
                    <>
                        <LiveSearch
                            value={filters.q}
                            placeholder="Servis no, seri no, telefon ya da müşteri"
                            onSearch={(term, done) =>
                                go(filters.status, term, done)
                            }
                        />
                        <Button onClick={() => setIntakeOpen(true)}>
                            <ClipboardCheck />
                            Servis kayıt
                        </Button>
                    </>
                }
                tabs={
                    <div className="-mx-4 flex [scrollbar-width:none] gap-1 overflow-x-auto px-4 md:mx-0 md:px-0 [&::-webkit-scrollbar]:hidden">
                        {tabItems.map((tab) => (
                            <button
                                key={tab.code}
                                type="button"
                                onClick={() => go(tab.code)}
                                className={cn(
                                    'relative flex h-11 items-center gap-2 px-3 text-sm whitespace-nowrap',
                                    filters.status === tab.code
                                        ? 'font-semibold text-foreground'
                                        : 'font-medium text-muted-foreground hover:text-foreground',
                                )}
                            >
                                {/* Etkin sekmenin alt çizgisi. */}
                                {filters.status === tab.code && (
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

                {records.data.length === 0 ? (
                    <Empty className="border">
                        <EmptyHeader>
                            <EmptyMedia variant="icon">
                                <Wrench />
                            </EmptyMedia>
                            <EmptyTitle>Servis kaydı yok</EmptyTitle>
                            <EmptyDescription>
                                Bu süzgece uyan servis kaydı bulunmuyor.
                            </EmptyDescription>
                        </EmptyHeader>
                    </Empty>
                ) : (
                    <div className="flex flex-col gap-4">
                        {/* Telefonda kart listesi; geniş ekranda tablo. */}
                        <ul className="flex flex-col gap-2.5 md:hidden">
                            {records.data.map((record) => (
                                <li
                                    key={record.id}
                                    className="rounded-xl border bg-card"
                                >
                                    <Link
                                        href={show(record.id)}
                                        className="block p-4 active:bg-accent/60"
                                    >
                                        <div className="flex items-center justify-between gap-2">
                                            <span className="text-sm font-semibold tabular-nums">
                                                {record.number}
                                            </span>
                                            {record.status && (
                                                <StatusPill
                                                    name={record.status.name}
                                                    color={record.status.color}
                                                />
                                            )}
                                        </div>
                                        <div className="mt-2 truncate font-medium">
                                            {record.customer?.name}
                                            {record.customer?.phone_display && (
                                                <span className="font-normal text-muted-foreground tabular-nums">
                                                    {' '}
                                                    {
                                                        record.customer
                                                            .phone_display
                                                    }
                                                </span>
                                            )}
                                        </div>
                                        <div className="truncate text-sm text-muted-foreground">
                                            {record.equipment?.label}
                                        </div>
                                        <div className="mt-3 flex items-center justify-between text-xs text-muted-foreground">
                                            <span>
                                                Kayıt{' '}
                                                {formatDate(record.received_at)}
                                            </span>
                                            {record.balance > 0 && (
                                                <span className="text-sm font-semibold text-foreground tabular-nums">
                                                    {formatMinor(
                                                        record.balance,
                                                    )}
                                                </span>
                                            )}
                                        </div>
                                    </Link>
                                </li>
                            ))}
                        </ul>

                        <div className="hidden overflow-hidden rounded-xl border bg-card md:block">
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Servis no</TableHead>
                                        <TableHead>Müşteri</TableHead>
                                        <TableHead>Cihaz</TableHead>
                                        <TableHead>Durum</TableHead>
                                        <TableHead>Kayıt</TableHead>
                                        <ExtensionHeads
                                            extensions={extensions}
                                        />
                                        <TableHead className="text-right">
                                            Kalan
                                        </TableHead>
                                        <TableHead className="w-0" />
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {records.data.map((record) => (
                                        <TableRow
                                            key={record.id}
                                            className="cursor-pointer"
                                            onClick={() =>
                                                router.visit(show(record.id))
                                            }
                                        >
                                            <TableCell>
                                                <Link
                                                    href={show(record.id)}
                                                    className="font-medium tabular-nums hover:underline"
                                                    onClick={(event) =>
                                                        event.stopPropagation()
                                                    }
                                                >
                                                    {record.number}
                                                </Link>
                                            </TableCell>
                                            <TableCell>
                                                <div className="font-medium">
                                                    {record.customer?.name}
                                                </div>
                                                <div className="text-xs text-muted-foreground tabular-nums">
                                                    {record.customer
                                                        ?.phone_display ?? ''}
                                                </div>
                                            </TableCell>
                                            <TableCell>
                                                <div className="text-sm">
                                                    {record.equipment?.label}
                                                </div>
                                                {record.equipment
                                                    ?.serial_no && (
                                                    <div className="font-mono text-xs text-muted-foreground">
                                                        {
                                                            record.equipment
                                                                .serial_no
                                                        }
                                                    </div>
                                                )}
                                            </TableCell>
                                            <TableCell>
                                                {record.status && (
                                                    <StatusPill
                                                        name={
                                                            record.status.name
                                                        }
                                                        color={
                                                            record.status.color
                                                        }
                                                    />
                                                )}
                                            </TableCell>
                                            <TableCell className="text-sm text-muted-foreground">
                                                {formatDate(record.received_at)}
                                            </TableCell>
                                            <ExtensionCells
                                                target="service"
                                                id={record.id}
                                                extensions={extensions}
                                                rows={rowExtensions}
                                            />
                                            <TableCell className="text-right tabular-nums">
                                                {record.balance > 0
                                                    ? formatMinor(
                                                          record.balance,
                                                      )
                                                    : '-'}
                                            </TableCell>
                                            <TableCell
                                                className="text-right"
                                                onClick={(event) =>
                                                    event.stopPropagation()
                                                }
                                            >
                                                <div className="flex justify-end">
                                                    <Button
                                                        variant="ghost"
                                                        size="icon"
                                                        title="Kayıt fişi"
                                                        aria-label={`${record.number} kayıt fişi`}
                                                        asChild
                                                    >
                                                        <a
                                                            href={
                                                                receipt(
                                                                    {
                                                                        record: record.id,
                                                                        type: 'intake',
                                                                    },
                                                                    {
                                                                        query: {
                                                                            print: 1,
                                                                        },
                                                                    },
                                                                ).url
                                                            }
                                                            target="_blank"
                                                            rel="noopener"
                                                        >
                                                            <Printer />
                                                        </a>
                                                    </Button>
                                                </div>
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        </div>

                        <DataPagination paginator={records} />
                    </div>
                )}
            </Page>

            <ScanIntakeDialog open={intakeOpen} onOpenChange={setIntakeOpen} />
        </>
    );
}

ServiceIndex.layout = {
    breadcrumbs: [{ title: 'Servisler', href: index() }],
};
