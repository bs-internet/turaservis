import { Head, Link, router } from '@inertiajs/react';
import { Coins } from 'lucide-react';
import { DataPagination } from '@/components/data-pagination';
import { FormField, SelectInput } from '@/components/panel/form';
import { EmptyState, Page, TableCard } from '@/components/panel/page';
import { StatTile } from '@/components/panel/reports';
import { StatusPill } from '@/components/panel/status-pill';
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
import { receivables } from '@/routes/panel/reports';
import { show } from '@/routes/panel/service';
import type { Paginated } from '@/types';

type Receivable = {
    id: string;
    number: string;
    status: { name: string | null; color: string | null };
    customer: string | null;
    phone: string | null;
    received_at: string | null;
    delivered_at: string | null;
    /** Kuruş. */
    payable: number;
    paid: number;
    balance: number;
};

type Props = {
    filters: { state: string };
    total: number;
    count: number;
    records: Paginated<Receivable>;
};

const STATES = [
    { value: 'delivered', label: 'Teslim edilmiş (borçlu çıkmış)' },
    { value: 'open', label: 'Serviste' },
];

/** Raporlar · Alacaklar: kalan borcu olan kayıtlar, en eski önce. */
export default function ReportsReceivables({
    filters,
    total,
    count,
    records,
}: Props) {
    return (
        <>
            <Head title="Alacaklar" />

            <Page
                inset
                title="Alacaklar"
                description="Kalan borcu olan servis kayıtları (iptaller hariç). En eski kayıt en üstte."
            >
                <div className="flex flex-col gap-3 sm:flex-row sm:items-end">
                    <FormField label="Kayıtlar" className="sm:w-72">
                        <SelectInput
                            value={filters.state}
                            onChange={(value) =>
                                router.get(
                                    receivables().url,
                                    { state: value || undefined },
                                    { preserveState: true },
                                )
                            }
                            options={STATES}
                            placeholder="Hepsi"
                            aria-label="Kayıtlar"
                        />
                    </FormField>
                </div>

                <div className="grid grid-cols-2 gap-3">
                    <StatTile
                        title="Toplam alacak"
                        value={formatMinor(total)}
                    />
                    <StatTile title="Kayıt" value={count} />
                </div>

                {records.data.length === 0 ? (
                    <EmptyState
                        icon={Coins}
                        title="Alacak yok"
                        description="Kalan borcu olan servis kaydı bulunmuyor."
                    />
                ) : (
                    <TableCard>
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Servis</TableHead>
                                    <TableHead>Durum</TableHead>
                                    <TableHead>Kayıt / teslim</TableHead>
                                    <TableHead className="text-right">
                                        Tutar
                                    </TableHead>
                                    <TableHead className="text-right">
                                        Ödenen
                                    </TableHead>
                                    <TableHead className="text-right">
                                        Kalan
                                    </TableHead>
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
                                                className="font-medium hover:underline"
                                                onClick={(event) =>
                                                    event.stopPropagation()
                                                }
                                            >
                                                {record.number}
                                            </Link>
                                            <div className="text-xs text-muted-foreground">
                                                {[record.customer, record.phone]
                                                    .filter(Boolean)
                                                    .join(' · ')}
                                            </div>
                                        </TableCell>
                                        <TableCell>
                                            {record.status.name && (
                                                <StatusPill
                                                    name={record.status.name}
                                                    color={
                                                        record.status.color ??
                                                        'slate'
                                                    }
                                                />
                                            )}
                                        </TableCell>
                                        <TableCell className="text-sm whitespace-nowrap text-muted-foreground">
                                            {formatDate(record.received_at)}
                                            {record.delivered_at &&
                                                ` / ${formatDate(record.delivered_at)}`}
                                        </TableCell>
                                        <TableCell className="text-right tabular-nums">
                                            {formatMinor(record.payable)}
                                        </TableCell>
                                        <TableCell className="text-right text-muted-foreground tabular-nums">
                                            {formatMinor(record.paid)}
                                        </TableCell>
                                        <TableCell className="text-right font-medium tabular-nums">
                                            {formatMinor(record.balance)}
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </TableCard>
                )}

                <DataPagination paginator={records} />
            </Page>
        </>
    );
}

ReportsReceivables.layout = {
    breadcrumbs: [{ title: 'Alacaklar', href: receivables() }],
};
