import { Link } from '@inertiajs/react';
import { Globe2, MapPinned } from 'lucide-react';
import { DefinitionList } from '@/components/panel/definition-list';
import { Button } from '@/components/ui/button';
import {
    deleted,
    destroy,
    index,
    status,
    store,
    update,
} from '@/routes/panel/tools/definitions/countries';
import { index as cityIndex } from '@/routes/panel/tools/definitions/countries/cities';
import type { Country, Paginated } from '@/types';

type Props = {
    countries: Paginated<Country>;
    defaults: { default_country_id: string | null };
};

export default function CountryIndex({ countries, defaults }: Props) {
    return (
        <DefinitionList
            title="Ülkeler"
            description="Ülke kayıtları; şehirler ülkeye bağlı açılır."
            singular="ülke"
            icon={Globe2}
            items={countries}
            isDefault={(country) => country.id === defaults.default_country_id}
            columns={[
                {
                    label: 'Kod',
                    cell: (country) => country.code,
                    className: 'font-mono',
                },
            ]}
            fields={[
                { name: 'name', label: 'Ad', wide: true },
                { name: 'code', label: 'Kod', maxLength: 3, hint: 'Ör. TR' },
            ]}
            rowActions={(country) => (
                <Button asChild variant="outline" size="sm">
                    <Link href={cityIndex(country).url}>
                        <MapPinned />
                        Şehirler
                    </Link>
                </Button>
            )}
            routes={{
                store: store(),
                update: (country) => update(country.id),
                destroy: (country) => destroy(country.id),
                status: (country) => status(country.id),
                deleted: deleted(),
            }}
        />
    );
}

CountryIndex.layout = {
    breadcrumbs: [{ title: 'Ülkeler', href: index() }],
};
