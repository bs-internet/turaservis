import { Head } from '@inertiajs/react';
import { Page } from '@/components/panel/page';
import { SectionOverview } from '@/components/panel/section-overview';
import type { OverviewSummary } from '@/components/panel/section-overview';
import { overview } from '@/routes/panel/settings/general';

/** Genel Ayarlar → Genel Bakış: bölümün sayfaları kart olarak, durum satırıyla. */
export default function GeneralOverview({
    summaries,
}: {
    summaries: Record<string, OverviewSummary>;
}) {
    return (
        <>
            <Head title="Genel Ayarlar" />

            <Page
                inset
                title="Genel Bakış"
                description="Panelin kimliği, firma bilgileri, bildirimler ve yedekleme. Düzenlemek istediğiniz bölümü seçin."
            >
                <SectionOverview
                    sectionKey="panel.settings.general"
                    summaries={summaries}
                />
            </Page>
        </>
    );
}

GeneralOverview.layout = {
    breadcrumbs: [{ title: 'Genel Ayarlar', href: overview() }],
};
