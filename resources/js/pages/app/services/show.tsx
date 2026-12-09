import { Head } from '@inertiajs/react';
import { ServiceDocumentView } from '@/components/service/service-document-view';
import { Slot } from '@/lib/extensions';
import { index } from '@/routes/app/services';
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

export default function MemberServiceShow({
    doc,
    history,
    extensions = {},
}: Props) {
    return (
        <>
            <Head title={doc.number} />

            <div className="flex max-w-2xl flex-col gap-4 p-4">
                <ServiceDocumentView doc={doc} history={history} />
                <Slot
                    name="app.service.show"
                    doc={doc}
                    extensions={extensions}
                />
            </div>
        </>
    );
}

MemberServiceShow.layout = {
    breadcrumbs: [{ title: 'Servislerim', href: index() }],
};
