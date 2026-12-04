import { Head } from '@inertiajs/react';
import { Page } from '@/components/panel/page';
import { SectionOverview } from '@/components/panel/section-overview';
import type { OverviewSummary } from '@/components/panel/section-overview';
import { overview } from '@/routes/panel/tools';

/** Sistem Araçları → Genel Bakış: bölümün sayfaları kart olarak, durum satırıyla. */
export default function ToolsOverview({
    summaries,
}: {
    summaries: Record<string, OverviewSummary>;
}) {
    return (
        <>
            <Head title="Sistem Araçları" />

            <Page
                inset
                title="Genel Bakış"
                description="Etkinlik kayıtları, önbellek ve eklentiler."
            >
                <SectionOverview
                    sectionKey="panel.tools"
                    summaries={summaries}
                />
            </Page>
        </>
    );
}

ToolsOverview.layout = {
    breadcrumbs: [{ title: 'Sistem Araçları', href: overview() }],
};
