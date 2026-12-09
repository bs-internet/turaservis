import { Head, Link } from '@inertiajs/react';
import { Wallet } from 'lucide-react';
import { DataPagination } from '@/components/data-pagination';
import Heading from '@/components/heading';
import { MemberServiceList } from '@/components/service/member-service-list';
import {
    Empty,
    EmptyDescription,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
} from '@/components/ui/empty';
import { formatDate } from '@/lib/format';
import { index } from '@/routes/app/payments';
import { show } from '@/routes/app/services';
import type { MemberServiceItem, Paginated } from '@/types';

type Props = {
    summary: { paid: string; balance: string; owed_count: number };
    /** Kalan borcu olan servisler. */
    owed: MemberServiceItem[];
    payments: Paginated<{
        id: string;
        amount: string;
        method: string;
        paid_at: string | null;
        service: { id: string; number: string } | null;
    }>;
};

/** Üye alanı → Ödemelerim: yapılan ödemeler ve kalan borç. */
export default function MemberPayments({ summary, owed, payments }: Props) {
    return (
        <>
            <Head title="Ödemelerim" />

            <div className="flex flex-col gap-5 p-4">
                <Heading
                    title="Ödemelerim"
                    description="Servislerinize yaptığınız ödemeler ve kalan tutarlar."
                />

                <div className="grid grid-cols-2 gap-3">
                    <div className="rounded-xl border bg-card p-4">
                        <div className="text-sm text-muted-foreground">
                            Toplam ödenen
                        </div>
                        <div className="mt-1 text-xl font-semibold tabular-nums">
                            {summary.paid}
                        </div>
                    </div>
                    <div className="rounded-xl border bg-card p-4">
                        <div className="text-sm text-muted-foreground">
                            Kalan borç
                        </div>
                        <div
                            className={
                                summary.owed_count > 0
                                    ? 'mt-1 text-xl font-semibold text-amber-700 tabular-nums dark:text-amber-400'
                                    : 'mt-1 text-xl font-semibold tabular-nums'
                            }
                        >
                            {summary.balance}
                        </div>
                    </div>
                </div>

                {owed.length > 0 && (
                    <div className="flex flex-col gap-3">
                        <h2 className="text-base font-semibold">
                            Ödemesi bekleyen servisler ({owed.length})
                        </h2>
                        <MemberServiceList items={owed} />
                    </div>
                )}

                <div className="flex flex-col gap-3">
                    <h2 className="text-base font-semibold">Ödemeler</h2>
                    {payments.data.length === 0 ? (
                        <Empty className="border">
                            <EmptyHeader>
                                <EmptyMedia variant="icon">
                                    <Wallet />
                                </EmptyMedia>
                                <EmptyTitle>Ödeme yok</EmptyTitle>
                                <EmptyDescription>
                                    Servislerinize yaptığınız ödemeler burada
                                    görünür.
                                </EmptyDescription>
                            </EmptyHeader>
                        </Empty>
                    ) : (
                        <>
                            <ul className="divide-y overflow-hidden rounded-xl border bg-card">
                                {payments.data.map((payment) => (
                                    <li
                                        key={payment.id}
                                        className="flex items-center justify-between gap-3 px-4 py-3"
                                    >
                                        <div className="min-w-0">
                                            <div className="text-sm font-medium tabular-nums">
                                                {payment.amount}
                                                <span className="font-normal text-muted-foreground">
                                                    {' '}
                                                    · {payment.method}
                                                </span>
                                            </div>
                                            <div className="text-xs text-muted-foreground">
                                                {payment.paid_at
                                                    ? formatDate(
                                                          payment.paid_at,
                                                      )
                                                    : '-'}
                                            </div>
                                        </div>
                                        {payment.service && (
                                            <Link
                                                href={show(payment.service.id)}
                                                className="shrink-0 font-mono text-sm text-primary hover:underline"
                                            >
                                                {payment.service.number}
                                            </Link>
                                        )}
                                    </li>
                                ))}
                            </ul>
                            <DataPagination paginator={payments} />
                        </>
                    )}
                </div>
            </div>
        </>
    );
}

MemberPayments.layout = {
    breadcrumbs: [{ title: 'Ödemelerim', href: index() }],
};
