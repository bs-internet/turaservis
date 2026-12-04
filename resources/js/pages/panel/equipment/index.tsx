import { Head, Link, router } from '@inertiajs/react';
import { ArrowRight, MonitorSmartphone, X } from 'lucide-react';
import { DataPagination } from '@/components/data-pagination';
import { EquipmentSection } from '@/components/panel/equipment-section';
import { SelectInput } from '@/components/panel/form';
import {
    ExtensionCells,
    ExtensionFilters,
    ExtensionHeads,
    extensionQuery,
} from '@/components/panel/list-extensions';
import { LiveSearch } from '@/components/panel/live-search';
import { Button } from '@/components/ui/button';
import {
    Empty,
    EmptyContent,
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
import { index, show } from '@/routes/panel/equipment';
import { show as serviceShow } from '@/routes/panel/service';
import type {
    Equipment,
    ListExtensions,
    Option,
    Paginated,
    RowExtensions,
} from '@/types';

type Props = {
    equipment: Paginated<Equipment>;
    filters: { q: string; category: string; brand: string };
    categories: Option[];
    brands: Option[];
    extensions?: ListExtensions;
    rowExtensions?: RowExtensions;
};

/**
 * "Servis" sütunu: tek kayıt varsa doğrudan o kayda, birden çok kayıt varsa
 * cihaz kartının servis geçmişine gider (aynı cihaz servise tekrar gelebilir).
 */
function ServiceCount({ item }: { item: Equipment }) {
    const count = item.service_records_count ?? 0;

    if (count === 0) {
        return <span className="text-muted-foreground">-</span>;
    }

    if (count === 1 && item.latest_service_id) {
        return (
            <Link
                href={serviceShow(item.latest_service_id)}
                className="inline-flex items-center gap-1 text-sm font-medium text-primary hover:underline"
            >
                Kayda git
                <ArrowRight className="size-3.5" />
            </Link>
        );
    }

    return (
        <Link
            href={`${show(item.id).url}#servis-gecmisi`}
            className="inline-flex items-center gap-1 text-sm font-medium text-primary hover:underline"
        >
            {count} kayıt
            <ArrowRight className="size-3.5" />
        </Link>
    );
}

export default function EquipmentIndex({
    equipment,
    filters,
    categories,
    brands,
    extensions,
    rowExtensions,
}: Props) {
    const filtered =
        filters.q !== '' || filters.category !== '' || filters.brand !== '';

    const go = (
        next: Partial<{ q: string; category: string; brand: string }>,
        done?: () => void,
    ) => {
        const query = { ...filters, ...next };

        router.get(
            index().url,
            {
                q: query.q || undefined,
                category: query.category || undefined,
                brand: query.brand || undefined,
                ...extensionQuery(extensions),
            },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
                onFinish: done,
            },
        );
    };

    return (
        <>
            <Head title="Cihazlar" />

            <EquipmentSection
                description="Servise gelmiş bütün cihazlar. Yeni cihaz servis kaydı açılırken eklenir."
                actions={
                    <LiveSearch
                        value={filters.q}
                        placeholder="Seri no, model ya da müşteri"
                        onSearch={(term, done) => go({ q: term }, done)}
                    />
                }
            >
                {/* Geniş ekranda süzgeçler tablo başlığında; telefonda (tablo yok) burada. */}
                <div className="flex flex-wrap items-center gap-2 md:hidden">
                    <SelectInput
                        value={filters.category}
                        onChange={(value) => go({ category: value })}
                        options={categories}
                        placeholder="Tüm kategoriler"
                        className="flex-1"
                    />
                    <SelectInput
                        value={filters.brand}
                        onChange={(value) => go({ brand: value })}
                        options={brands}
                        placeholder="Tüm markalar"
                        className="flex-1"
                    />
                </div>

                <ExtensionFilters extensions={extensions} />

                {equipment.data.length === 0 ? (
                    <Empty className="border">
                        <EmptyHeader>
                            <EmptyMedia variant="icon">
                                <MonitorSmartphone />
                            </EmptyMedia>
                            <EmptyTitle>Cihaz bulunamadı</EmptyTitle>
                            <EmptyDescription>
                                {filtered
                                    ? 'Bu süzgece uyan cihaz yok.'
                                    : 'Servis kaydında girilen cihazlar burada listelenir.'}
                            </EmptyDescription>
                        </EmptyHeader>
                        {(filters.category !== '' || filters.brand !== '') && (
                            <EmptyContent>
                                <Button
                                    variant="outline"
                                    onClick={() =>
                                        go({ category: '', brand: '' })
                                    }
                                >
                                    <X />
                                    Süzgeçleri temizle
                                </Button>
                            </EmptyContent>
                        )}
                    </Empty>
                ) : (
                    <div className="flex flex-col gap-4">
                        {/* Telefonda kart listesi; geniş ekranda tablo. */}
                        <ul className="divide-y overflow-hidden rounded-xl border bg-card md:hidden">
                            {equipment.data.map((item) => (
                                <li key={item.id}>
                                    <Link
                                        href={show(item.id)}
                                        className="flex items-center justify-between gap-3 px-4 py-3 active:bg-accent/60"
                                    >
                                        <div className="min-w-0">
                                            <div className="truncate font-medium">
                                                {item.label}
                                            </div>
                                            <div className="truncate text-sm text-muted-foreground">
                                                {item.serial_no && (
                                                    <span className="font-mono">
                                                        {item.serial_no}
                                                    </span>
                                                )}
                                                {item.serial_no &&
                                                    item.customer &&
                                                    ' · '}
                                                {item.customer?.name}
                                            </div>
                                        </div>
                                        <span className="shrink-0 rounded-full bg-muted px-2 text-xs text-muted-foreground tabular-nums">
                                            {item.service_records_count ?? 0}{' '}
                                            servis
                                        </span>
                                    </Link>
                                </li>
                            ))}
                        </ul>

                        <div className="hidden overflow-hidden rounded-xl border bg-card md:block">
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Cihaz</TableHead>
                                        <TableHead>
                                            <SelectInput
                                                value={filters.category}
                                                onChange={(value) =>
                                                    go({ category: value })
                                                }
                                                options={categories}
                                                placeholder="Kategori"
                                                aria-label="Kategoriye göre süz"
                                                className="w-40"
                                                triggerClassName={cn(
                                                    '-ml-2 h-8 border-transparent px-2 font-medium text-muted-foreground shadow-none hover:bg-accent/60',
                                                    filters.category !== '' &&
                                                        'text-foreground',
                                                )}
                                            />
                                        </TableHead>
                                        <TableHead>
                                            <SelectInput
                                                value={filters.brand}
                                                onChange={(value) =>
                                                    go({ brand: value })
                                                }
                                                options={brands}
                                                placeholder="Marka"
                                                aria-label="Markaya göre süz"
                                                className="w-40"
                                                triggerClassName={cn(
                                                    '-ml-2 h-8 border-transparent px-2 font-medium text-muted-foreground shadow-none hover:bg-accent/60',
                                                    filters.brand !== '' &&
                                                        'text-foreground',
                                                )}
                                            />
                                        </TableHead>
                                        <TableHead>Seri no</TableHead>
                                        <TableHead>Müşteri</TableHead>
                                        <ExtensionHeads
                                            extensions={extensions}
                                        />
                                        <TableHead className="text-right">
                                            Servis
                                        </TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {equipment.data.map((item) => (
                                        <TableRow
                                            key={item.id}
                                            className="cursor-pointer"
                                            onClick={() =>
                                                router.visit(show(item.id))
                                            }
                                        >
                                            <TableCell>
                                                <Link
                                                    href={show(item.id)}
                                                    className="font-medium hover:underline"
                                                    onClick={(event) =>
                                                        event.stopPropagation()
                                                    }
                                                >
                                                    {/* Kategori ve marka ayrı sütunda; burada model. */}
                                                    {item.model || item.label}
                                                </Link>
                                            </TableCell>
                                            <TableCell className="text-sm text-muted-foreground">
                                                {item.category ?? '-'}
                                            </TableCell>
                                            <TableCell className="text-sm">
                                                {item.brand ?? '-'}
                                            </TableCell>
                                            <TableCell className="font-mono text-xs">
                                                {item.serial_no ?? '-'}
                                            </TableCell>
                                            <TableCell>
                                                {item.customer?.name ?? '-'}
                                            </TableCell>
                                            <ExtensionCells
                                                target="equipment"
                                                id={item.id}
                                                extensions={extensions}
                                                rows={rowExtensions}
                                            />
                                            <TableCell
                                                className="text-right"
                                                onClick={(event) =>
                                                    event.stopPropagation()
                                                }
                                            >
                                                <ServiceCount item={item} />
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        </div>

                        <DataPagination paginator={equipment} />
                    </div>
                )}
            </EquipmentSection>
        </>
    );
}

EquipmentIndex.layout = {
    breadcrumbs: [{ title: 'Cihazlar', href: index() }],
};
