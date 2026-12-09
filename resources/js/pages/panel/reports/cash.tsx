import { Head, Link, router } from '@inertiajs/react';
import { Wallet } from 'lucide-react';
import { DataPagination } from '@/components/data-pagination';
import { FormField, SelectInput } from '@/components/panel/form';
import { EmptyState, Page, TableCard } from '@/components/panel/page';
import { PeriodFilter, StatTile } from '@/components/panel/reports';
import type { ReportPeriod } from '@/components/panel/reports';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { formatDateTime } from '@/lib/format';
import { formatMinor } from '@/lib/money';
import { cash } from '@/routes/panel/reports';
import { show } from '@/routes/panel/service';
import type { Option, Paginated } from '@/types';

type CashPayment = {
    id: string;
    paid_at: string;
    record: { id: string; number: string | null };
    customer: string | null;
    method: string;
    method_label: string;
    /** Kuruş. */
    amount: number;
    received_by: string | null;
    note: string | null;
};

type Props = {
    period: ReportPeriod;
    filters: { method: string };
    methods: Option[];
    totals: { method: string; label: string; count: number; amount: number }[];
    total: number;
    payments: Paginated<CashPayment>;
};

/** Raporlar · Kasa: dönemdeki tahsilatlar ve yönteme göre toplamlar. */
export default function ReportsCash({
    period,
    filters,
    methods,
    totals,
    total,
    payments,
}: Props) {
    const extra = { method: filters.method || undefined };

    return (
        <>
            <Head title="Kasa" />

            <Page
                inset
                title="Kasa"
                description="Alınan ödemeler: gün sonu, haftalık ya da istediğiniz tarih aralığı."
            >
                <PeriodFilter url={cash().url} period={period} extra={extra}>
                    <FormField label="Ödeme yöntemi" className="lg:w-56">
                        <SelectInput
                            value={filters.method}
                            onChange={(value) =>
                                router.get(
                                    cash().url,
                                    {
                                        period: period.period,
                                        ...(period.period === 'custom'
                                            ? {
                                                  from: period.from,
                                                  to: period.to,
                                              }
                                            : {}),
                                        method: value || undefined,
                                    },
                                    {
                                        preserveState: true,
                                        preserveScroll: true,
                                    },
                                )
                            }
                            options={methods}
                            placeholder="Tüm yöntemler"
                            aria-label="Ödeme yöntemi"
                        />
                    </FormField>
                </PeriodFilter>

                <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
                    <StatTile
                        title="Toplam"
                        value={formatMinor(total)}
                        hint={`${payments.total} tahsilat`}
                    />
                    {totals.map((row) => (
                        <StatTile
                            key={row.method}
                            title={row.label}
                            value={formatMinor(row.amount)}
                            hint={`${row.count} tahsilat`}
                        />
                    ))}
                </div>

                {payments.data.length === 0 ? (
                    <EmptyState
                        icon={Wallet}
                        title="Bu dönemde tahsilat yok"
                        description="Farklı bir dönem ya da ödeme yöntemi seçin."
                    />
                ) : (
                    <TableCard>
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Tarih</TableHead>
                                    <TableHead>Servis</TableHead>
                                    <TableHead>Yöntem</TableHead>
                                    <TableHead>Alan</TableHead>
                                    <TableHead className="text-right">
                                        Tutar
                                    </TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {payments.data.map((payment) => (
                                    <TableRow
                                        key={payment.id}
                                        className="cursor-pointer"
                                        onClick={() =>
                                            router.visit(
                                                show(payment.record.id),
                                            )
                                        }
                                    >
                                        <TableCell className="text-sm whitespace-nowrap text-muted-foreground">
                                            {formatDateTime(payment.paid_at)}
                                        </TableCell>
                                        <TableCell>
                                            <Link
                                                href={show(payment.record.id)}
                                                className="font-medium hover:underline"
                                                onClick={(event) =>
                                                    event.stopPropagation()
                                                }
                                            >
                                                {payment.record.number}
                                            </Link>
                                            <div className="text-xs text-muted-foreground">
                                                {payment.customer}
                                                {payment.note &&
                                                    ` · ${payment.note}`}
                                            </div>
                                        </TableCell>
                                        <TableCell className="text-sm">
                                            {payment.method_label}
                                        </TableCell>
                                        <TableCell className="text-sm text-muted-foreground">
                                            {payment.received_by ?? '—'}
                                        </TableCell>
                                        <TableCell className="text-right font-medium tabular-nums">
                                            {formatMinor(payment.amount)}
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </TableCard>
                )}

                <DataPagination paginator={payments} />
            </Page>
        </>
    );
}

ReportsCash.layout = {
    breadcrumbs: [{ title: 'Kasa', href: cash() }],
};
