import { Head, Link } from '@inertiajs/react';
import { MonitorSmartphone } from 'lucide-react';
import Heading from '@/components/heading';
import { StatusPill } from '@/components/panel/status-pill';
import {
    Empty,
    EmptyDescription,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
} from '@/components/ui/empty';
import { formatDate } from '@/lib/format';
import { index, show } from '@/routes/app/equipment';
import { show as serviceShow } from '@/routes/app/services';

type Props = {
    equipment: {
        id: string;
        label: string;
        serial_no: string | null;
        services: {
            id: string;
            number: string;
            status: { name: string | null; color: string | null };
            received_at: string | null;
        }[];
    }[];
};

export default function MemberEquipment({ equipment }: Props) {
    return (
        <>
            <Head title="Cihazlarım" />

            <div className="flex flex-col gap-5 p-4">
                <Heading
                    title="Cihazlarım"
                    description="Servisimizde kayıtlı cihazlarınız ve servis geçmişleri."
                />

                {equipment.length === 0 ? (
                    <Empty className="border">
                        <EmptyHeader>
                            <EmptyMedia variant="icon">
                                <MonitorSmartphone />
                            </EmptyMedia>
                            <EmptyTitle>Kayıtlı cihaz yok</EmptyTitle>
                            <EmptyDescription>
                                Servise bıraktığınız cihazlar burada görünür.
                            </EmptyDescription>
                        </EmptyHeader>
                    </Empty>
                ) : (
                    <div className="grid gap-4 md:grid-cols-2">
                        {equipment.map((item) => (
                            <section
                                key={item.id}
                                className="rounded-xl border bg-card p-4"
                            >
                                <div className="flex items-start gap-3">
                                    <MonitorSmartphone className="mt-0.5 size-5 shrink-0 text-muted-foreground" />
                                    <div className="min-w-0">
                                        <h2 className="font-medium">
                                            <Link
                                                href={show(item.id)}
                                                className="hover:underline"
                                            >
                                                {item.label}
                                            </Link>
                                        </h2>
                                        <div className="font-mono text-xs text-muted-foreground">
                                            {item.serial_no ?? 'Seri no yok'}
                                        </div>
                                    </div>
                                </div>

                                {item.services.length > 0 && (
                                    <ul className="mt-3 divide-y border-t">
                                        {item.services.map((service) => (
                                            <li key={service.id}>
                                                <Link
                                                    href={serviceShow(
                                                        service.id,
                                                    )}
                                                    className="flex items-center justify-between gap-3 py-2 text-sm hover:underline"
                                                >
                                                    <span className="font-mono">
                                                        {service.number}
                                                    </span>
                                                    <span className="flex items-center gap-2">
                                                        <span className="text-xs text-muted-foreground">
                                                            {formatDate(
                                                                service.received_at,
                                                            )}
                                                        </span>
                                                        {service.status
                                                            .name && (
                                                            <StatusPill
                                                                name={
                                                                    service
                                                                        .status
                                                                        .name
                                                                }
                                                                color={
                                                                    service
                                                                        .status
                                                                        .color ??
                                                                    'slate'
                                                                }
                                                            />
                                                        )}
                                                    </span>
                                                </Link>
                                            </li>
                                        ))}
                                    </ul>
                                )}
                            </section>
                        ))}
                    </div>
                )}
            </div>
        </>
    );
}

MemberEquipment.layout = {
    breadcrumbs: [{ title: 'Cihazlarım', href: index() }],
};
