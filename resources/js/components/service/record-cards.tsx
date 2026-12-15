import { Link } from '@inertiajs/react';
import { Building2, MonitorSmartphone, User } from 'lucide-react';
import { Section } from '@/components/panel/page';
import { formatMinor } from '@/lib/money';
import { cn } from '@/lib/utils';
import { show as equipmentShow } from '@/routes/panel/equipment';
import { show as memberShow } from '@/routes/panel/members';
import type { ServiceRecordDetail } from '@/types';

/** Ara toplam, KDV, toplam, tahsil edilen, kalan. */
export function ServiceTotalsCard({ record }: { record: ServiceRecordDetail }) {
    const rows: [string, number][] = [
        ['Ara toplam', record.subtotal],
        ['KDV', record.tax_total],
        // Ücretsiz kalemler (modül notu); "Toplam" ödenecek tutardır.
        ...(record.deduction
            ? [
                  [record.deduction.label, -record.deduction.amount] as [
                      string,
                      number,
                  ],
              ]
            : []),
    ];

    return (
        <Section title="Özet">
            <dl className="space-y-1.5 text-sm">
                {rows.map(([label, value]) => (
                    <div key={label} className="flex justify-between">
                        <dt className="text-muted-foreground">{label}</dt>
                        <dd className="tabular-nums">{formatMinor(value)}</dd>
                    </div>
                ))}
                <div className="flex justify-between font-medium">
                    <dt>Toplam</dt>
                    <dd className="tabular-nums">
                        {formatMinor(record.payable)}
                    </dd>
                </div>
                <div className="flex justify-between">
                    <dt className="text-muted-foreground">Tahsil edilen</dt>
                    <dd className="tabular-nums">
                        {formatMinor(record.paid_total)}
                    </dd>
                </div>
                <div
                    className={cn(
                        'flex justify-between border-t pt-2 font-semibold',
                        record.balance > 0 &&
                            'text-amber-700 dark:text-amber-400',
                    )}
                >
                    <dt>Kalan</dt>
                    <dd className="tabular-nums">
                        {formatMinor(record.balance)}
                    </dd>
                </div>
            </dl>
        </Section>
    );
}

/** Müşteri ve cihaz kartı (bağlantılı). */
export function ServiceCustomerCard({
    record,
}: {
    record: ServiceRecordDetail;
}) {
    return (
        <Section title="Müşteri ve cihaz">
            <div className="flex items-start gap-3">
                {record.customer?.type === 'corporate' ? (
                    <Building2 className="mt-0.5 size-4 text-muted-foreground" />
                ) : (
                    <User className="mt-0.5 size-4 text-muted-foreground" />
                )}
                <div className="min-w-0 text-sm">
                    {record.customer?.member_id ? (
                        <Link
                            href={memberShow(record.customer.member_id)}
                            className="font-medium hover:underline"
                        >
                            {record.customer.name}
                        </Link>
                    ) : (
                        <span className="font-medium">
                            {record.customer?.name}
                        </span>
                    )}
                    <div className="text-muted-foreground tabular-nums">
                        {record.customer?.phone_display}
                    </div>
                    <div className="truncate text-muted-foreground">
                        {record.customer?.email}
                    </div>
                </div>
            </div>
            <div className="mt-4 flex items-start gap-3 border-t pt-4">
                <MonitorSmartphone className="mt-0.5 size-4 text-muted-foreground" />
                <div className="min-w-0 text-sm">
                    {record.equipment && !record.equipment.deleted ? (
                        <Link
                            href={equipmentShow(record.equipment.id)}
                            className="font-medium hover:underline"
                        >
                            {record.equipment.label}
                        </Link>
                    ) : (
                        <span className="font-medium">
                            {record.equipment?.label}
                        </span>
                    )}
                    <div className="font-mono text-xs text-muted-foreground">
                        {record.equipment?.serial_no ?? 'Seri no yok'}
                    </div>
                </div>
            </div>
        </Section>
    );
}
