import { DefinitionDeletedList } from '@/components/panel/definition-list';
import { index as countryIndex } from '@/routes/panel/tools/definitions/countries';
import {
    forceDelete,
    index,
    restore,
} from '@/routes/panel/tools/definitions/countries/cities/districts';
import type { City, Country, District, Paginated } from '@/types';

type Props = {
    districts: Paginated<District>;
    country: { data: Country };
    city: { data: City };
};

export default function DistrictDeleted({ districts, country, city }: Props) {
    const parent = { country: country.data, city: city.data };

    return (
        <DefinitionDeletedList
            title={`Silinen ${city.data.name} ilçeleri`}
            items={districts}
            routes={{
                back: index(parent),
                restore: (district) =>
                    restore({ ...parent, district: district.id }),
                forceDelete: (district) =>
                    forceDelete({ ...parent, district: district.id }),
            }}
        />
    );
}

DistrictDeleted.layout = {
    breadcrumbs: [{ title: 'Silinen İlçeler', href: countryIndex() }],
};
