import { Head } from '@inertiajs/react';
import { Page } from '@/components/panel/page';
import { SectionOverview } from '@/components/panel/section-overview';
import type { OverviewSummary } from '@/components/panel/section-overview';
import { overview } from '@/routes/panel/tools/definitions';

/** Tanımlamalar → Genel Bakış: bölümün sayfaları kart olarak, durum satırıyla. */
export default function DefinitionsOverview({
    summaries,
}: {
    summaries: Record<string, OverviewSummary>;
}) {
    return (
        <>
            <Head title="Tanımlamalar" />

            <Page
                inset
                title="Genel Bakış"
                description="Bölgeler, diller, para birimleri ve vergi oranları."
            >
                <SectionOverview
                    sectionKey="panel.tools.definitions"
                    summaries={summaries}
                    sort
                />
            </Page>
        </>
    );
}

DefinitionsOverview.layout = {
    breadcrumbs: [{ title: 'Tanımlamalar', href: overview() }],
};
