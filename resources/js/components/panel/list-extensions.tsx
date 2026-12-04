import { Link, router } from '@inertiajs/react';
import { EllipsisVertical } from 'lucide-react';
import { SelectInput } from '@/components/panel/form';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { TableCell, TableHead } from '@/components/ui/table';
import { Slot, useHasSlot } from '@/lib/extensions';
import { resolveNavIcon } from '@/lib/navigation-icons';
import type { ListExtensions, RowExtensions } from '@/types';

/**
 * Liste ekranlarında modüllerin eklediği filtre, sütun ve satır eylemleri
 * (App\Support\Registry\ExtensionRegistry). Çekirdek liste sayfası yalnız bu
 * bileşenleri yerleştirir; modülün adını bilmez.
 *
 * Sütun hücresi varsayılan olarak sunucudan gelen değeri yazı olarak gösterir;
 * modül `registerSlot('{hedef}.cell.{anahtar}', Bileşen)` ile kendi hücresini
 * çizebilir (bileşen `value` ve `id` alır).
 */

/** Seçili modül filtreleri, sayfanın kendi sorgusuna eklenmek üzere. */
export function extensionQuery(
    extensions: ListExtensions | undefined,
): Record<string, string> {
    return Object.fromEntries(
        (extensions?.filters ?? [])
            .filter((filter) => filter.value !== '')
            .map((filter) => [`x_${filter.key}`, filter.value]),
    );
}

/** Modül filtreleri: seçim adresin sorgusuna yazılır, sayfa 1'e döner. */
export function ExtensionFilters({
    extensions,
}: {
    extensions: ListExtensions | undefined;
}) {
    if (!extensions || extensions.filters.length === 0) {
        return null;
    }

    const change = (key: string, value: string) => {
        const params = new URLSearchParams(window.location.search);
        params.delete('page');

        if (value === '') {
            params.delete(`x_${key}`);
        } else {
            params.set(`x_${key}`, value);
        }

        router.get(window.location.pathname, Object.fromEntries(params), {
            preserveState: true,
            preserveScroll: true,
        });
    };

    return (
        <div className="flex flex-wrap gap-2">
            {extensions.filters.map((filter) => (
                <SelectInput
                    key={filter.key}
                    className="w-full sm:w-48"
                    value={filter.value}
                    onChange={(value) => change(filter.key, value)}
                    options={filter.options}
                    placeholder={filter.label}
                    aria-label={filter.label}
                />
            ))}
        </div>
    );
}

export function ExtensionHeads({
    extensions,
}: {
    extensions: ListExtensions | undefined;
}) {
    return (
        <>
            {extensions?.columns.map((column) => (
                <TableHead key={column.key}>{column.title}</TableHead>
            ))}
            {extensions?.hasActions && (
                <TableHead className="w-10">
                    <span className="sr-only">Eylemler</span>
                </TableHead>
            )}
        </>
    );
}

function Cell({
    target,
    columnKey,
    id,
    value,
}: {
    target: string;
    columnKey: string;
    id: string;
    value: unknown;
}) {
    const slot = `${target}.cell.${columnKey}`;
    const custom = useHasSlot(slot);

    if (custom) {
        return <Slot name={slot} value={value} id={id} />;
    }

    if (value === null || value === undefined || value === '') {
        return <span className="text-muted-foreground">-</span>;
    }

    return <>{String(value)}</>;
}

export function ExtensionCells({
    target,
    id,
    extensions,
    rows,
}: {
    target: 'service' | 'customer' | 'equipment';
    id: string;
    extensions: ListExtensions | undefined;
    rows: RowExtensions | undefined;
}) {
    if (!extensions) {
        return null;
    }

    const row = rows?.[id];

    return (
        <>
            {extensions.columns.map((column) => (
                <TableCell key={column.key} className="text-sm">
                    <Cell
                        target={target}
                        columnKey={column.key}
                        id={id}
                        value={row?.columns[column.key]}
                    />
                </TableCell>
            ))}
            {extensions.hasActions && (
                <TableCell
                    className="text-right"
                    onClick={(event) => event.stopPropagation()}
                >
                    {row && row.actions.length > 0 && (
                        <DropdownMenu>
                            <DropdownMenuTrigger asChild>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    className="size-8"
                                    aria-label="Eylemler"
                                >
                                    <EllipsisVertical />
                                </Button>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent align="end">
                                {row.actions.map((action) => {
                                    const Icon = resolveNavIcon(action.icon);

                                    return (
                                        <DropdownMenuItem
                                            key={action.key}
                                            asChild
                                        >
                                            <Link href={action.href}>
                                                {Icon && <Icon />}
                                                {action.label}
                                            </Link>
                                        </DropdownMenuItem>
                                    );
                                })}
                            </DropdownMenuContent>
                        </DropdownMenu>
                    )}
                </TableCell>
            )}
        </>
    );
}
