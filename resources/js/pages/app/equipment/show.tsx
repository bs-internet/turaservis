import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, Wrench } from 'lucide-react';
import Heading from '@/components/heading';
import { MemberServiceList } from '@/components/service/member-service-list';
import { Button } from '@/components/ui/button';
import {
    Empty,
    EmptyDescription,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
} from '@/components/ui/empty';
import { formatDate } from '@/lib/format';
import { index } from '@/routes/app/equipment';
import type { MemberServiceItem } from '@/types';

type Props = {
    equipment: {
        id: string;
        label: string;
        category: string | null;
        brand: string | null;
        model: string | null;
        serial_no: string | null;
        created_at: string | null;
    };
    services: MemberServiceItem[];
    /** Müşteriye gösterilen özel alanlar. */
    customFields: { label: string; value: string }[];
};

/** Üye alanı → Cihazlarım → cihaz: kartı ve bütün servis geçmişi. */
export default function MemberEquipmentShow({
    equipment,
    services,
    customFields,
}: Props) {
    const rows: [string, string | null][] = [
        ['Kategori', equipment.category],
        ['Marka', equipment.brand],
        ['Model', equipment.model],
        ['Seri numarası', equipment.serial_no],
        [
            'İlk kayıt',
            equipment.created_at ? formatDate(equipment.created_at) : null,
        ],
        ...customFields.map((field): [string, string | null] => [
            field.label,
            field.value,
        ]),
    ];

    return (
        <>
            <Head title={equipment.label} />

            <div className="flex flex-col gap-5 p-4">
                <div className="flex items-start justify-between gap-3">
                    <Heading
                        title={equipment.label}
                        description="Cihazınızın bilgileri ve servis geçmişi."
                    />
                    <Button asChild variant="outline" size="sm">
                        <Link href={index()}>
                            <ArrowLeft />
                            Cihazlarım
                        </Link>
                    </Button>
                </div>

                <section className="rounded-xl border bg-card">
                    <dl className="grid divide-y sm:grid-cols-2 sm:divide-y-0">
                        {rows.map(([label, value]) => (
                            <div
                                key={label}
                                className="flex items-center justify-between gap-3 px-4 py-3 sm:border-b"
                            >
                                <dt className="text-sm text-muted-foreground">
                                    {label}
                                </dt>
                                <dd
                                    className={
                                        label === 'Seri numarası'
                                            ? 'font-mono text-sm'
                                            : 'text-sm font-medium'
                                    }
                                >
                                    {value || '-'}
                                </dd>
                            </div>
                        ))}
                    </dl>
                </section>

                <div className="flex flex-col gap-3">
                    <h2 className="text-base font-semibold">
                        Servis geçmişi ({services.length})
                    </h2>
                    {services.length === 0 ? (
                        <Empty className="border">
                            <EmptyHeader>
                                <EmptyMedia variant="icon">
                                    <Wrench />
                                </EmptyMedia>
                                <EmptyTitle>Servis kaydı yok</EmptyTitle>
                                <EmptyDescription>
                                    Bu cihaz için açılmış servis kaydı
                                    bulunmuyor.
                                </EmptyDescription>
                            </EmptyHeader>
                        </Empty>
                    ) : (
                        <MemberServiceList items={services} />
                    )}
                </div>
            </div>
        </>
    );
}

MemberEquipmentShow.layout = {
    breadcrumbs: [{ title: 'Cihazlarım', href: index() }],
};
