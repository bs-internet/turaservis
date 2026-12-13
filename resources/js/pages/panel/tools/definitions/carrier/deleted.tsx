import { DefinitionDeletedList } from '@/components/panel/definition-list';
import {
    deleted,
    forceDelete,
    index,
    restore,
} from '@/routes/panel/tools/definitions/carriers';
import type { Carrier, Paginated } from '@/types';

type Props = {
    carriers: Paginated<Carrier>;
};

export default function CarrierDeleted({ carriers }: Props) {
    return (
        <DefinitionDeletedList
            title="Silinen Kargo Firmaları"
            items={carriers}
            routes={{
                back: index(),
                restore: (carrier) => restore(carrier.id),
                forceDelete: (carrier) => forceDelete(carrier.id),
            }}
        />
    );
}

CarrierDeleted.layout = {
    breadcrumbs: [{ title: 'Silinen Kargo Firmaları', href: deleted() }],
};
