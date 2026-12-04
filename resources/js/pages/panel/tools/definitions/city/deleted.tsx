import { DefinitionDeletedList } from '@/components/panel/definition-list';
import { index as countryIndex } from '@/routes/panel/tools/definitions/countries';
import {
    forceDelete,
    index,
    restore,
} from '@/routes/panel/tools/definitions/countries/cities';
import type { City, Country, Paginated } from '@/types';

type Props = {
    cities: Paginated<City>;
    country: { data: Country };
};

export default function CityDeleted({ cities, country }: Props) {
    const parent = country.data;

    return (
        <DefinitionDeletedList
            title={`Silinen ${parent.name} şehirleri`}
            items={cities}
            columns={[
                {
                    label: 'Kod',
                    cell: (city) => city.code,
                    className: 'font-mono',
                },
            ]}
            routes={{
                back: index(parent),
                restore: (city) => restore({ country: parent, city: city.id }),
                forceDelete: (city) =>
                    forceDelete({ country: parent, city: city.id }),
            }}
        />
    );
}

CityDeleted.layout = {
    breadcrumbs: [{ title: 'Silinen Şehirler', href: countryIndex() }],
};
