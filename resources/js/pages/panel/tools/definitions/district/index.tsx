import { MapPin } from 'lucide-react';
import { DefinitionList } from '@/components/panel/definition-list';
import { index as countryIndex } from '@/routes/panel/tools/definitions/countries';
import { index as cityIndex } from '@/routes/panel/tools/definitions/countries/cities';
import {
    deleted,
    destroy,
    status,
    store,
    update,
} from '@/routes/panel/tools/definitions/countries/cities/districts';
import type { City, Country, District, Paginated } from '@/types';

type Props = {
    districts: Paginated<District>;
    country: { data: Country };
    city: { data: City };
};

export default function DistrictIndex({ districts, country, city }: Props) {
    const parent = { country: country.data, city: city.data };

    return (
        <DefinitionList
            title={`${city.data.name} ilçeleri`}
            description="İlçeler ait oldukları şehir altında yönetilir."
            singular="ilçe"
            icon={MapPin}
            items={districts}
            back={{
                label: `${country.data.name} şehirleri`,
                href: cityIndex(country.data),
            }}
            columns={[]}
            fields={[{ name: 'name', label: 'Ad', wide: true }]}
            routes={{
                store: store(parent),
                update: (district) => update({ ...parent, district }),
                destroy: (district) => destroy({ ...parent, district }),
                status: (district) => status({ ...parent, district }),
                deleted: deleted(parent),
            }}
        />
    );
}

DistrictIndex.layout = {
    breadcrumbs: [{ title: 'İlçeler', href: countryIndex() }],
};
