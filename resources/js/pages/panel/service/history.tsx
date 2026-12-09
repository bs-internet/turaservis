import { Head } from '@inertiajs/react';
import { Clock } from 'lucide-react';
import { ActivityChanges } from '@/components/panel/activity-changes';
import { Section } from '@/components/panel/page';
import { ServiceRecordShell } from '@/components/service/record-shell';
import type { ServiceRecordPageProps } from '@/components/service/record-shell';
import { formatDateTime } from '@/lib/format';
import { index } from '@/routes/panel/service';
import type { Activity } from '@/types';

/**
 * Servis kaydı · Geçmiş sekmesi: kayda yazılan işlemler solda (telefonda
 * üstte), durum değişiklikleri sağ sütunda.
 */
export default function ServiceHistory({
    record: { data: record },
    activities,
    ...shell
}: ServiceRecordPageProps & { activities: { data: Activity[] } }) {
    return (
        <>
            <Head title={`${record.number} · Geçmiş`} />

            <ServiceRecordShell record={record} {...shell}>
                <div className="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
                    <Section
                        title="İşlem geçmişi"
                        description="Kayda yazılan her işlem: kim, ne zaman, ne değişti."
                        flush
                        className="min-w-0"
                    >
                        {activities.data.length === 0 ? (
                            <p className="px-4 py-4 text-sm text-muted-foreground md:px-5">
                                Henüz işlem yok.
                            </p>
                        ) : (
                            <ul className="divide-y">
                                {activities.data.map((activity) => (
                                    <li
                                        key={activity.id}
                                        className="flex flex-col gap-1 px-4 py-3 md:px-5"
                                    >
                                        <span className="text-sm">
                                            {activity.description}
                                        </span>
                                        <span className="flex items-center gap-1 text-xs text-muted-foreground">
                                            <Clock className="size-3" />
                                            {formatDateTime(
                                                activity.created_at,
                                            )}
                                        </span>
                                        <ActivityChanges activity={activity} />
                                    </li>
                                ))}
                            </ul>
                        )}
                    </Section>

                    <Section
                        title="Durum geçmişi"
                        description="Müşteri takip sayfasında yalnız durum adını ve zamanını görür."
                    >
                        <ol className="relative ml-1 flex flex-col gap-5 border-l pl-5">
                            {record.status_changes.map((change) => (
                                <li
                                    key={change.id}
                                    className="relative text-sm"
                                >
                                    <span className="absolute top-1.5 -left-[26px] size-2.5 rounded-full border-2 border-background bg-muted-foreground/60" />
                                    <div className="font-medium">
                                        {change.from_name
                                            ? `${change.from_name} → ${change.to_name}`
                                            : change.to_name}
                                    </div>
                                    <div className="flex items-center gap-1 text-xs text-muted-foreground">
                                        <Clock className="size-3" />
                                        {formatDateTime(change.changed_at)}
                                        {change.changed_by &&
                                            ` · ${change.changed_by}`}
                                    </div>
                                    {change.note && (
                                        <p className="mt-1 text-xs whitespace-pre-line text-muted-foreground">
                                            {change.note}
                                        </p>
                                    )}
                                </li>
                            ))}
                        </ol>
                    </Section>
                </div>
            </ServiceRecordShell>
        </>
    );
}

ServiceHistory.layout = {
    breadcrumbs: [{ title: 'Servisler', href: index() }],
};
