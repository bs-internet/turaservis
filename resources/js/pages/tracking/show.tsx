import { Head } from '@inertiajs/react';
import { PoweredBy } from '@/components/powered-by';
import { ServiceDocumentView } from '@/components/service/service-document-view';
import { Slot } from '@/lib/extensions';
import type {
    DetailExtensions,
    ServiceDocument,
    ServiceHistoryStep,
} from '@/types';

type Props = {
    doc: ServiceDocument;
    history: ServiceHistoryStep[];
    extensions?: DetailExtensions;
};

/**
 * Müşterinin servis takip sayfası. İmzalı bağlantı + kayıt fişindeki takip
 * şifresiyle açılır (oturum gerekmez); fişte yazandan fazlasını göstermez.
 */
export default function TrackingShow({ doc, history, extensions = {} }: Props) {
    return (
        <>
            <Head title={`Servis takibi · ${doc.number}`}>
                <meta name="robots" content="noindex, nofollow" />
            </Head>

            <div className="min-h-svh bg-muted/40">
                <div className="mx-auto flex max-w-xl flex-col gap-4 px-4 py-8">
                    <header className="flex items-center justify-between gap-4">
                        <img
                            src={doc.business.logo}
                            alt={doc.business.name}
                            className="max-h-10 max-w-48 object-contain"
                        />
                        <span className="text-sm text-muted-foreground">
                            Servis takibi
                        </span>
                    </header>

                    <ServiceDocumentView doc={doc} history={history} />

                    <Slot
                        name="tracking.sections"
                        doc={doc}
                        extensions={extensions}
                    />

                    <PoweredBy className="text-center" />
                </div>
            </div>
        </>
    );
}
