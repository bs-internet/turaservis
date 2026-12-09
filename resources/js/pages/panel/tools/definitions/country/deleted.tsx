import { DefinitionDeletedList } from '@/components/panel/definition-list';
import {
    deleted,
    forceDelete,
    index,
    restore,
} from '@/routes/panel/tools/definitions/countries';
import type { Country, Paginated } from '@/types';

type Props = {
    countries: Paginated<Country>;
};

export default function CountryDeleted({ countries }: Props) {
    return (
        <DefinitionDeletedList
            title="Silinen Ülkeler"
            items={countries}
            columns={[
                {
                    label: 'Kod',
                    cell: (country) => country.code,
                    className: 'font-mono',
                },
            ]}
            routes={{
                back: index(),
                restore: (country) => restore(country.id),
                forceDelete: (country) => forceDelete(country.id),
            }}
        />
    );
}

CountryDeleted.layout = {
    breadcrumbs: [{ title: 'Silinen Ülkeler', href: deleted() }],
};
