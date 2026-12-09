import { DefinitionDeletedList } from '@/components/panel/definition-list';
import {
    deleted,
    forceDelete,
    index,
    restore,
} from '@/routes/panel/tools/definitions/currencies';
import type { Currency, Paginated } from '@/types';

type Props = {
    currencies: Paginated<Currency>;
};

export default function CurrencyDeleted({ currencies }: Props) {
    return (
        <DefinitionDeletedList
            title="Silinen Para Birimleri"
            items={currencies}
            columns={[
                {
                    label: 'Kod',
                    cell: (currency) => currency.code,
                    className: 'font-mono',
                },
            ]}
            routes={{
                back: index(),
                restore: (currency) => restore(currency.id),
                forceDelete: (currency) => forceDelete(currency.id),
            }}
        />
    );
}

CurrencyDeleted.layout = {
    breadcrumbs: [{ title: 'Silinen Para Birimleri', href: deleted() }],
};
