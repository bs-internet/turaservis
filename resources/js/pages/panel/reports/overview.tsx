import { Head } from '@inertiajs/react';
import { Page, Section } from '@/components/panel/page';
import { CountList, PeriodFilter, StatTile } from '@/components/panel/reports';
import type { ReportPeriod } from '@/components/panel/reports';
import { formatMinor } from '@/lib/money';
import { overview } from '@/routes/panel/reports';

type Count = { label: string; count: number };

type MethodTotal = {
    method: string;
    label: string;
    count: number;
    /** Kuruş. */
    amount: number;
};

type Props = {
    period: ReportPeriod;
    stats: {
        received: number;
        delivered: number;
        cancelled: number;
        /** Teslim edilen kayıtların tutarı, KDV dahil (kuruş). */
        revenue: number;
        revenue_net: number;
        collected: number;
        average_days: number | null;
        open: number;
        receivable: number;
    };
    methods: MethodTotal[];
    faults: Count[];
    categories: Count[];
    brands: Count[];
};

/** Raporlar · Özet: seçilen dönemin servis ve para özeti. */
export default function ReportsOverview({
    period,
    stats,
    methods,
    faults,
    categories,
    brands,
}: Props) {
    return (
        <>
            <Head title="Raporlar" />

            <Page
                inset
                title="Özet"
                description="Dönemde açılan ve teslim edilen servisler, ciro ve tahsilat."
            >
                <PeriodFilter url={overview().url} period={period} />

                <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
                    <StatTile
                        title="Ciro"
                        value={formatMinor(stats.revenue)}
                        hint={`KDV hariç ${formatMinor(stats.revenue_net)} · teslim edilenlerden müşteriye düşen`}
                    />
                    <StatTile
                        title="Tahsilat"
                        value={formatMinor(stats.collected)}
                        hint="Dönemde alınan ödemeler"
                    />
                    <StatTile
                        title="Açılan / teslim edilen"
                        value={`${stats.received} / ${stats.delivered}`}
                        hint={
                            stats.cancelled > 0
                                ? `${stats.cancelled} iptal`
                                : 'İptal yok'
                        }
                    />
                    <StatTile
                        title="Ortalama teslim süresi"
                        value={
                            stats.average_days === null
                                ? '—'
                                : `${stats.average_days.toLocaleString('tr-TR')} gün`
                        }
                        hint="Kayıttan teslime"
                    />
                </div>

                <div className="grid grid-cols-2 gap-3">
                    <StatTile
                        title="Açık servis"
                        value={stats.open}
                        hint="Şu an serviste olan kayıtlar"
                    />
                    <StatTile
                        title="Alacak"
                        value={formatMinor(stats.receivable)}
                        hint="Şu an tahsil edilmemiş tutar"
                    />
                </div>

                <Section
                    title="Ödeme yöntemleri"
                    description="Dönemdeki tahsilatın dağılımı."
                >
                    <dl className="grid gap-4 sm:grid-cols-3">
                        {methods.map((method) => (
                            <div key={method.method}>
                                <dt className="text-sm text-muted-foreground">
                                    {method.label}
                                </dt>
                                <dd className="mt-1 text-lg font-semibold tabular-nums">
                                    {formatMinor(method.amount)}
                                </dd>
                                <dd className="text-xs text-muted-foreground">
                                    {method.count} tahsilat
                                </dd>
                            </div>
                        ))}
                    </dl>
                </Section>

                <div className="grid gap-6 lg:grid-cols-3">
                    <CountList
                        title="Sık arızalar"
                        description="Dönemde açılan kayıtlarda seçilen tanımlı arızalar."
                        rows={faults}
                        empty="Bu dönemde tanımlı arıza seçilmedi."
                    />
                    <CountList
                        title="Kategoriler"
                        description="Dönemde açılan kayıtların cihaz kategorisi."
                        rows={categories}
                        empty="Bu dönemde kayıt açılmadı."
                    />
                    <CountList
                        title="Markalar"
                        description="Dönemde açılan kayıtların cihaz markası."
                        rows={brands}
                        empty="Bu dönemde kayıt açılmadı."
                    />
                </div>
            </Page>
        </>
    );
}

ReportsOverview.layout = {
    breadcrumbs: [{ title: 'Raporlar', href: overview() }],
};
