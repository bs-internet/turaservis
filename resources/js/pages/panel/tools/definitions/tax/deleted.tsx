import { DefinitionDeletedList } from '@/components/panel/definition-list';
import {
    deleted,
    forceDelete,
    index,
    restore,
} from '@/routes/panel/tools/definitions/taxes';
import type { Paginated, Tax } from '@/types';

type Props = {
    taxes: Paginated<Tax>;
};

export default function TaxDeleted({ taxes }: Props) {
    return (
        <DefinitionDeletedList
            title="Silinen Vergi Oranları"
            items={taxes}
            columns={[{ label: 'Oran', cell: (tax) => `%${tax.rate}` }]}
            routes={{
                back: index(),
                restore: (tax) => restore(tax.id),
                forceDelete: (tax) => forceDelete(tax.id),
            }}
        />
    );
}

TaxDeleted.layout = {
    breadcrumbs: [{ title: 'Silinen Vergi Oranları', href: deleted() }],
};
