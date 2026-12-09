import { Head } from '@inertiajs/react';
import { Page } from '@/components/panel/page';
import { SectionOverview } from '@/components/panel/section-overview';
import type { OverviewSummary } from '@/components/panel/section-overview';
import { overview } from '@/routes/panel/settings/service';

/** Servis Tanımları → Genel Bakış: bölümün sayfaları kart olarak, durum satırıyla. */
export default function ServiceDefinitionsOverview({
    summaries,
}: {
    summaries: Record<string, OverviewSummary>;
}) {
    return (
        <>
            <Head title="Servis Tanımları" />

            <Page
                inset
                title="Genel Bakış"
                description="Servis akışının ayarları ve tanımları. Düzenlemek istediğiniz bölümü seçin."
            >
                <SectionOverview
                    sectionKey="panel.settings.service"
                    summaries={summaries}
                />
            </Page>
        </>
    );
}

ServiceDefinitionsOverview.layout = {
    breadcrumbs: [{ title: 'Servis Tanımları', href: overview() }],
};
