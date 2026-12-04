import { Head, router } from '@inertiajs/react';
import { Wrench } from 'lucide-react';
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
import { cn } from '@/lib/utils';
import { index } from '@/routes/app/services';
import type { MemberServiceItem, Paginated } from '@/types';

type Props = {
    filter: 'open' | 'all';
    records: Paginated<MemberServiceItem>;
};

const tabs = [
    { value: 'open', label: 'Devam edenler' },
    { value: 'all', label: 'Tümü' },
] as const;

export default function MemberServices({ filter, records }: Props) {
    return (
        <>
            <Head title="Servislerim" />

            <div className="flex flex-col gap-5 p-4">
                <Heading
                    title="Servislerim"
                    description="Servise bıraktığınız cihazların durumu ve geçmişi."
                />

                <div className="flex gap-1 border-b">
                    {tabs.map((tab) => (
                        <button
                            key={tab.value}
                            type="button"
                            onClick={() =>
                                router.get(
                                    index().url,
                                    { filter: tab.value },
                                    { preserveScroll: true },
                                )
                            }
                            className={cn(
                                '-mb-px border-b-2 px-3 py-2 text-sm',
                                filter === tab.value
                                    ? 'border-primary font-medium'
                                    : 'border-transparent text-muted-foreground hover:text-foreground',
                            )}
                        >
                            {tab.label}
                        </button>
                    ))}
                </div>

                {records.data.length === 0 ? (
                    <Empty className="border">
                        <EmptyHeader>
                            <EmptyMedia variant="icon">
                                <Wrench />
                            </EmptyMedia>
                            <EmptyTitle>
                                {filter === 'open'
                                    ? 'Devam eden servis yok'
                                    : 'Servis kaydı yok'}
                            </EmptyTitle>
                            <EmptyDescription>
                                Servise bıraktığınız cihazlar burada görünür.
                            </EmptyDescription>
                        </EmptyHeader>
                    </Empty>
                ) : (
                    <>
                        <MemberServiceList items={records.data} />
                        <DataPagination paginator={records} />
                    </>
                )}
            </div>
        </>
    );
}

MemberServices.layout = {
    breadcrumbs: [{ title: 'Servislerim', href: index() }],
};
