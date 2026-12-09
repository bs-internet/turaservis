import { Link } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';
import { StatusPill } from '@/components/panel/status-pill';
import { formatDate } from '@/lib/format';
import { show } from '@/routes/app/services';
import type { MemberServiceItem } from '@/types';

/** Üye alanında servis kayıtlarının listesi (başlangıç ve Servislerim). */
export function MemberServiceList({ items }: { items: MemberServiceItem[] }) {
    return (
        <ul className="divide-y overflow-hidden rounded-xl border bg-card">
            {items.map((item) => (
                <li key={item.id}>
                    <Link
                        href={show(item.id)}
                        className="flex items-center gap-4 px-4 py-3 hover:bg-muted/50"
                    >
                        <div className="min-w-0 flex-1">
                            <div className="flex flex-wrap items-center gap-2">
                                <span className="font-mono text-sm font-semibold">
                                    {item.number}
                                </span>
                                {item.status.name && (
                                    <StatusPill
                                        name={item.status.name}
                                        color={item.status.color ?? 'slate'}
                                    />
                                )}
                            </div>
                            <div className="mt-1 truncate text-sm">
                                {item.equipment.label ?? '-'}
                                {item.equipment.serial_no && (
                                    <span className="font-mono text-muted-foreground">
                                        {' '}
                                        · {item.equipment.serial_no}
                                    </span>
                                )}
                            </div>
                            <div className="mt-0.5 text-xs text-muted-foreground">
                                Kayıt {formatDate(item.received_at)}
                                {item.delivered_at
                                    ? ` · Teslim ${formatDate(item.delivered_at)}`
                                    : ''}
                            </div>
                        </div>
                        {item.balance && (
                            <div className="text-right text-sm">
                                <div className="text-xs text-muted-foreground">
                                    Kalan
                                </div>
                                <div className="font-medium tabular-nums">
                                    {item.balance}
                                </div>
                            </div>
                        )}
                        <ChevronRight className="size-4 shrink-0 text-muted-foreground" />
                    </Link>
                </li>
            ))}
        </ul>
    );
}
