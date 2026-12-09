import { Percent } from 'lucide-react';
import { DefinitionList } from '@/components/panel/definition-list';
import {
    deleted,
    destroy,
    index,
    status,
    store,
    update,
} from '@/routes/panel/tools/definitions/taxes';
import type { Paginated, Tax } from '@/types';

type Props = {
    taxes: Paginated<Tax>;
    defaults: { default_tax_id: string | null };
};

export default function TaxIndex({ taxes, defaults }: Props) {
    return (
        <DefinitionList
            title="Vergi Oranları"
            description="Servis kalemlerinde seçilen KDV oranları."
            singular="vergi oranı"
            icon={Percent}
            items={taxes}
            isDefault={(tax) => tax.id === defaults.default_tax_id}
            columns={[
                {
                    label: 'Oran',
                    cell: (tax) => `%${tax.rate}`,
                    className: 'tabular-nums',
                },
            ]}
            fields={[
                { name: 'name', label: 'Ad', wide: true },
                {
                    name: 'rate',
                    label: 'Oran (%)',
                    type: 'number',
                    min: 0,
                    step: '0.01',
                },
            ]}
            routes={{
                store: store(),
                update: (tax) => update(tax.id),
                destroy: (tax) => destroy(tax.id),
                status: (tax) => status(tax.id),
                deleted: deleted(),
            }}
        />
    );
}

TaxIndex.layout = {
    breadcrumbs: [{ title: 'Vergi Oranları', href: index() }],
};
