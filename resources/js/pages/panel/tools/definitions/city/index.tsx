import { Link } from '@inertiajs/react';
import { Map, MapPin } from 'lucide-react';
import { DefinitionList } from '@/components/panel/definition-list';
import { Button } from '@/components/ui/button';
import { index as countryIndex } from '@/routes/panel/tools/definitions/countries';
import {
    deleted,
    destroy,
    status,
    store,
    update,
} from '@/routes/panel/tools/definitions/countries/cities';
import { index as districtIndex } from '@/routes/panel/tools/definitions/countries/cities/districts';
import type { City, Country, Paginated } from '@/types';

type Props = {
    cities: Paginated<City>;
    country: { data: Country };
};

export default function CityIndex({ cities, country }: Props) {
    const parent = country.data;

    return (
        <DefinitionList
            title={`${parent.name} şehirleri`}
            description="Şehirler ait oldukları ülke altında yönetilir."
            singular="şehir"
            icon={Map}
            items={cities}
            back={{ label: 'Ülkeler', href: countryIndex() }}
            columns={[
                {
                    label: 'Kod',
                    cell: (city) => city.code,
                    className: 'font-mono',
                },
            ]}
            fields={[
                { name: 'name', label: 'Ad', wide: true },
                { name: 'code', label: 'Kod', hint: 'Ör. plaka kodu' },
            ]}
            rowActions={(city) => (
                <Button asChild variant="outline" size="sm">
                    <Link href={districtIndex({ country: parent, city }).url}>
                        <MapPin />
                        İlçeler
                    </Link>
                </Button>
            )}
            routes={{
                store: store(parent),
                update: (city) => update({ country: parent, city }),
                destroy: (city) => destroy({ country: parent, city }),
                status: (city) => status({ country: parent, city }),
                deleted: deleted(parent),
            }}
        />
    );
}

CityIndex.layout = {
    breadcrumbs: [{ title: 'Şehirler', href: countryIndex() }],
};
