import { Head, Link } from '@inertiajs/react';
import { Building2, MonitorSmartphone, Wrench } from 'lucide-react';
import Heading from '@/components/heading';
import { MemberServiceList } from '@/components/service/member-service-list';
import { Button } from '@/components/ui/button';
import { account, dashboard } from '@/routes/app';
import { index as equipmentIndex } from '@/routes/app/equipment';
import { index as servicesIndex } from '@/routes/app/services';
import type { MemberServiceItem } from '@/types';

type Props = {
    openServices: MemberServiceItem[];
    counts: { services: number; equipment: number };
};

export default function Dashboard({ openServices, counts }: Props) {
    const shortcuts = [
        {
            title: 'Servislerim',
            description: `${counts.services} servis kaydı`,
            href: servicesIndex({ query: { filter: 'all' } }),
            icon: Wrench,
        },
        {
            title: 'Cihazlarım',
            description: `${counts.equipment} kayıtlı cihaz`,
            href: equipmentIndex(),
            icon: MonitorSmartphone,
        },
        {
            title: 'Hesabım',
            description: 'İletişim ve adres bilgileriniz.',
            href: account(),
            icon: Building2,
        },
    ];

    return (
        <>
            <Head title="Başlangıç" />

            <div className="flex flex-col gap-6 p-4">
                <Heading
                    title="Başlangıç"
                    description="Servisteki cihazlarınızın güncel durumu."
                />

                <section className="flex flex-col gap-3">
                    <h2 className="text-sm font-semibold">
                        Devam eden servisler
                    </h2>
                    {openServices.length === 0 ? (
                        <p className="rounded-xl border border-dashed p-4 text-sm text-muted-foreground">
                            Şu an serviste cihazınız yok.
                        </p>
                    ) : (
                        <MemberServiceList items={openServices} />
                    )}
                </section>

                <div className="grid gap-4 md:grid-cols-3">
                    {shortcuts.map((item) => (
                        <div
                            key={item.title}
                            className="flex flex-col justify-between gap-4 rounded-lg border p-4"
                        >
                            <div className="flex items-start gap-3">
                                <item.icon className="size-5 text-muted-foreground" />
                                <div>
                                    <h2 className="font-medium">
                                        {item.title}
                                    </h2>
                                    <p className="mt-1 text-sm text-muted-foreground">
                                        {item.description}
                                    </p>
                                </div>
                            </div>

                            <Button asChild variant="secondary">
                                <Link href={item.href}>Aç</Link>
                            </Button>
                        </div>
                    ))}
                </div>
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Başlangıç',
            href: dashboard(),
        },
    ],
};
